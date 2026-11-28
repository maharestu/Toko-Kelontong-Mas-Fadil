<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\MovementType;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashierController extends Controller
{
    /**
     * Tampilkan halaman utama kasir (POS katalog produk).
     */
    public function index(Request $request): View
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $categories = Category::withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name', 'asc')
            ->get();

        $customers = Customer::orderBy('name', 'asc')->get();
        $totalActiveProducts = $products->count();

        return view('cashier.index', [
            'products' => $products,
            'categories' => $categories,
            'customers' => $customers,
            'totalActiveProducts' => $totalActiveProducts,
            'preselectedCustomerId' => $request->integer('customer_id') ?: null,
            'preselectedPayment' => $request->string('payment')->toString(),
        ]);
    }

    /**
     * Tampilkan halaman keranjang belanja & pilihan metode pembayaran kasir.
     */
    public function cart(Request $request): View
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $customers = Customer::with(['sales.payments'])
            ->orderBy('name', 'asc')
            ->get()
            ->map(function (Customer $customer): array {
                $creditSales = $customer->sales->where('payment_type', PaymentType::Kredit);
                $unpaidKasbon = (float) $creditSales->sum(fn (Sale $sale): float => $sale->remainingDebt());
                $hasOverdue = $creditSales->contains(fn (Sale $sale): bool => $sale->isOverdue());
                $txCount = $customer->sales->count();

                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'initials' => $customer->initials(),
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                    'transactions_count' => $txCount,
                    'is_langganan' => $txCount >= 2,
                    'unpaid_kasbon' => $unpaidKasbon,
                    'has_overdue' => $hasOverdue,
                ];
            })
            ->values();

        $nextSaleId = ((int) (Sale::max('id') ?? 0)) + 1;
        $nextNotaCode = '#KSR-'.str_pad((string) $nextSaleId, 4, '0', STR_PAD_LEFT);

        return view('cashier.cart', [
            'products' => $products,
            'customers' => $customers,
            'nextNotaCode' => $nextNotaCode,
        ]);
    }

    /**
     * Tampilkan riwayat transaksi / nota kasir.
     */
    public function history(Request $request): View
    {
        Carbon::setLocale('id');
        $user = $request->user();

        $query = Sale::with(['customer', 'payments', 'saleDetails.product'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($user?->isKasir()) {
            $query->where('user_id', $user->id);
        }

        $sales = $query->take(100)->get();

        $transactions = $sales->map(function (Sale $sale): array {
            $badge = $sale->paymentBadgeLabel();

            return [
                'id' => $sale->id,
                'nota_code' => $sale->notaCode(),
                'customer_display' => $sale->displayCustomerName(),
                'time_label' => $sale->created_at->isToday()
                    ? $sale->created_at->format('H:i').' WIB'
                    : $sale->created_at->translatedFormat('d M Y').' • '.$sale->created_at->format('H:i').' WIB',
                'full_time' => $sale->created_at->translatedFormat('d M Y').' • '.$sale->created_at->format('H:i').' WIB',
                'is_today' => $sale->created_at->isToday(),
                'total_amount' => (float) $sale->total_amount,
                'paid_amount' => $sale->paidAmount(),
                'remaining_debt' => $sale->remainingDebt(),
                'badge_label' => $badge,
                'is_kasbon' => $sale->isCredit(),
                'is_overdue' => $sale->isOverdue(),
                'order_type' => $sale->order_type === OrderType::Delivery ? 'Antar / Titip' : 'Langsung di Toko',
                'items_count' => (int) $sale->saleDetails->sum('quantity'),
                'items' => $sale->saleDetails->map(fn (SaleDetail $d): array => [
                    'name' => $d->product?->name ?? 'Produk',
                    'unit' => $d->product?->unit ?? 'pcs',
                    'qty' => $d->quantity,
                    'price' => (float) $d->selling_price_snapshot,
                    'subtotal' => (float) $d->subtotal,
                ])->values()->all(),
            ];
        })->values();

        $todaySales = $sales->filter(fn (Sale $sale): bool => $sale->created_at->isToday());

        return view('cashier.history', [
            'transactions' => $transactions,
            'todayCount' => $todaySales->count(),
            'todayTotal' => (float) $todaySales->sum('total_amount'),
        ]);
    }

    /**
     * Proses transaksi penjualan kasir dan simpan ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'redirect_to' => 'nullable|string|in:index,cart',
            'customer_type' => 'nullable|string|in:umum,registered',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'order_type' => 'required|string|in:direct,delivery',
            'delivery_address' => 'nullable|string|max:500',
            'payment_type' => 'required|string|in:langsung,kredit',
            'payment_method' => 'nullable|string|in:cash,transfer,qris',
            'paid_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $userId = Auth::id() ?? 1;

        $saleData = DB::transaction(function () use ($validated, $userId): array {
            $productIds = collect($validated['items'])->pluck('product_id');
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            $totalAmount = 0;
            $itemsDetail = [];

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    abort(422, 'Produk tidak ditemukan.');
                }

                if ($product->stock < $item['quantity']) {
                    abort(422, "Stok untuk {$product->name} tidak mencukupi (sisa {$product->stock}).");
                }

                $sellingPrice = (float) $product->current_selling_price;
                $costPrice = (float) $product->current_purchase_price;
                $subtotal = $sellingPrice * $item['quantity'];
                $totalAmount += $subtotal;

                $itemsDetail[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'selling_price' => $sellingPrice,
                    'cost_price' => $costPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $customerName = 'Pelanggan Umum';
            $customerId = null;
            $customerModel = null;

            if (($validated['customer_type'] ?? 'umum') === 'registered' && ! empty($validated['customer_id'])) {
                $customerModel = Customer::find($validated['customer_id']);
                if ($customerModel) {
                    $customerId = $customerModel->id;
                    $customerName = $customerModel->name;
                }
            } elseif (! empty($validated['customer_name'])) {
                $customerName = trim($validated['customer_name']);
            }

            $orderTypeEnum = $validated['order_type'] === 'delivery' ? OrderType::Delivery : OrderType::Direct;
            $paymentTypeEnum = $validated['payment_type'] === 'kredit' ? PaymentType::Kredit : PaymentType::Langsung;

            $sale = Sale::create([
                'user_id' => $userId,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'order_type' => $orderTypeEnum,
                'total_amount' => $totalAmount,
                'payment_type' => $paymentTypeEnum,
                'due_date' => $paymentTypeEnum === PaymentType::Kredit ? ($validated['due_date'] ?? null) : null,
            ]);

            foreach ($itemsDetail as $detail) {
                SaleDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $detail['product']->id,
                    'quantity' => $detail['quantity'],
                    'selling_price_snapshot' => $detail['selling_price'],
                    'cost_price_snapshot' => $detail['cost_price'],
                    'subtotal' => $detail['subtotal'],
                ]);

                // Kurangi stok produk
                $detail['product']->decrement('stock', $detail['quantity']);

                // Catat mutasi stok
                StockMovement::create([
                    'product_id' => $detail['product']->id,
                    'user_id' => $userId,
                    'movement_type' => MovementType::Sale,
                    'quantity_change' => -$detail['quantity'],
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                ]);
            }

            if ($orderTypeEnum === OrderType::Delivery) {
                $deliveryAddress = trim((string) ($validated['delivery_address'] ?? ''));
                if ($deliveryAddress === '' && $customerModel && $customerModel->address) {
                    $deliveryAddress = $customerModel->address;
                }

                if ($deliveryAddress !== '') {
                    Delivery::create([
                        'sale_id' => $sale->id,
                        'delivery_address' => $deliveryAddress,
                        'scheduled_at' => now(),
                        'status' => DeliveryStatus::Menunggu,
                    ]);
                }
            }

            // Catat Pembayaran jika Tunai/Langsung
            $paidAmount = $paymentTypeEnum === PaymentType::Langsung
                ? (float) ($validated['paid_amount'] ?? $totalAmount)
                : 0.0;
            $change = $paymentTypeEnum === PaymentType::Langsung
                ? max(0, $paidAmount - $totalAmount)
                : 0.0;

            $paymentMethodLabel = 'Kasbon';

            if ($paymentTypeEnum === PaymentType::Langsung) {
                $paymentMethod = match ($validated['payment_method'] ?? 'cash') {
                    'transfer' => PaymentMethod::Transfer,
                    'qris' => PaymentMethod::Qris,
                    default => PaymentMethod::Cash,
                };

                $paymentMethodLabel = match ($paymentMethod) {
                    PaymentMethod::Transfer => 'Transfer',
                    PaymentMethod::Qris => 'QRIS',
                    default => 'Tunai',
                };

                Payment::create([
                    'sale_id' => $sale->id,
                    'user_id' => $userId,
                    'amount' => min($paidAmount, $totalAmount),
                    'payment_method' => $paymentMethod,
                    'paid_at' => now(),
                    'notes' => 'Pembayaran Kasir Langsung',
                ]);
            }

            return [
                'sale_id' => $sale->id,
                'nota_code' => $sale->notaCode(),
                'customer_name' => $customerName,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change' => $change,
                'item_count' => count($itemsDetail),
                'total_qty' => collect($itemsDetail)->sum('quantity'),
                'payment_type' => $paymentTypeEnum->value,
                'payment_method_label' => $paymentMethodLabel,
                'due_date' => $sale->due_date?->translatedFormat('d M Y'),
            ];
        });

        $redirectRoute = ($validated['redirect_to'] ?? 'index') === 'cart'
            ? 'cashier.cart'
            : 'cashier.index';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Transaksi kasir berhasil diselesaikan!')
            ->with('sale_receipt', $saleData);
    }
}
