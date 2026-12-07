<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\MovementType;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CashierCartService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function __construct(private CashierCartService $cartService) {}

    /**
     * Tampilkan halaman utama kasir (POS katalog produk).
     */
    public function index(Request $request): View
    {
        $userId = $request->user()?->id;

        if (session('sale_receipt')) {
            $this->cartService->clear($userId);
        }

        $this->cartService->applyPreselection(
            $userId,
            $request->integer('customer_id') ?: null,
            $request->string('payment')->toString(),
        );

        $allActiveProducts = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $cartSummary = $this->cartService->buildSummary($userId, $allActiveProducts);

        $search = trim($request->string('search')->toString());
        $selectedCategory = $request->string('category_id')->toString() ?: 'all';

        $filteredProducts = $allActiveProducts->filter(function (Product $product) use ($search, $selectedCategory): bool {
            if ($selectedCategory !== 'all' && (string) ($product->category_id ?? 0) !== $selectedCategory) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $nameMatch = str_contains(mb_strtolower($product->name), $needle);
                $categoryMatch = str_contains(mb_strtolower($product->category?->name ?? 'Umum'), $needle);

                return $nameMatch || $categoryMatch;
            }

            return true;
        })->values();

        $categories = Category::withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name', 'asc')
            ->get();

        $viewData = [
            'products' => $filteredProducts,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'cartQtyByProduct' => $cartSummary['cartQtyByProduct'],
            'totalItemCount' => $cartSummary['totalItemCount'],
            'totalUniqueCount' => $cartSummary['totalUniqueCount'],
            'totalCartPrice' => $cartSummary['totalCartPrice'],
        ];

        if ($request->header('X-Partial-Content') === '1') {
            return view('cashier.partials.catalog-grid', $viewData);
        }

        return view('cashier.index', $viewData);
    }

    /**
     * Tampilkan halaman keranjang belanja & pilihan metode pembayaran kasir.
     */
    public function cart(Request $request): View
    {
        $userId = $request->user()?->id;

        if (session('sale_receipt')) {
            $this->cartService->clear($userId);
        }

        $allActiveProducts = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $cartSummary = $this->cartService->buildSummary($userId, $allActiveProducts);
        $cartState = $this->cartService->getState($userId);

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

        $selectedCustomer = null;
        if ($cartState['customer_type'] === 'registered' && ! empty($cartState['customer_id'])) {
            $selectedCustomer = $customers->firstWhere('id', (int) $cartState['customer_id']);
        }

        $customerDisplayTitle = 'Pelanggan Umum';
        $customerDisplayInitials = 'UM';

        if ($selectedCustomer) {
            $customerDisplayTitle = $selectedCustomer['name'];
            $customerDisplayInitials = $selectedCustomer['initials'];
        } elseif (trim((string) $cartState['customer_name']) !== '') {
            $customerDisplayTitle = trim((string) $cartState['customer_name']);
            $customerDisplayInitials = Customer::makeInitials($customerDisplayTitle);
        }

        if ($selectedCustomer) {
            $segment = $selectedCustomer['is_langganan'] ? 'Langganan' : 'Terdaftar';
            $customerDisplaySubtitle = $selectedCustomer['unpaid_kasbon'] > 0
                ? $segment.' • Kasbon Rp '.number_format($selectedCustomer['unpaid_kasbon'], 0, ',', '.')
                : $segment.' • Tanpa kasbon';
        } else {
            $customerDisplaySubtitle = $cartState['order_type'] === 'delivery'
                ? 'Walk-in • Antar / Titip'
                : 'Walk-in • Langsung di Toko';
        }

        $couriers = User::where('role', UserRole::Kurir)
            ->orderBy('name', 'asc')
            ->get(['id', 'name']);

        $nextSaleId = ((int) (Sale::max('id') ?? 0)) + 1;
        $nextNotaCode = '#KSR-'.str_pad((string) $nextSaleId, 4, '0', STR_PAD_LEFT);

        return view('cart.index', [
            'cartItems' => $cartSummary['cartItems'],
            'totalItemCount' => $cartSummary['totalItemCount'],
            'totalUniqueCount' => $cartSummary['totalUniqueCount'],
            'totalCartPrice' => $cartSummary['totalCartPrice'],
            'cartState' => $cartState,
            'customers' => $customers,
            'couriers' => $couriers,
            'selectedCustomer' => $selectedCustomer,
            'customerDisplayTitle' => $customerDisplayTitle,
            'customerDisplayInitials' => $customerDisplayInitials,
            'customerDisplaySubtitle' => $customerDisplaySubtitle,
            'nextNotaCode' => $nextNotaCode,
            'quickCashNominals' => [5000, 10000, 20000, 50000, 100000],
        ]);
    }

    /**
     * Tambahkan 1 item produk ke keranjang sesi kasir.
     */
    public function addCartItem(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $userId = $request->user()?->id;

        if ($request->expectsJson()) {
            if (! $product->is_active || $product->stock <= 0) {
                return response()->json([
                    'message' => "Produk '{$product->name}' sedang habis atau tidak aktif.",
                ], 422);
            }

            $state = $this->cartService->getState($userId);
            $currentQty = (int) ($state['items'][$product->id] ?? 0);
            if ($currentQty >= (int) $product->stock) {
                return response()->json(array_merge(
                    ['message' => "Maksimal stok {$product->name} ({$product->stock}) sudah di keranjang."],
                    $this->buildLightweightCartPayload($userId, $product->id),
                ), 422);
            }

            $this->cartService->addItem($userId, $product);

            return response()->json($this->buildLightweightCartPayload($userId, $product->id));
        }

        $this->cartService->addItem($userId, $product);

        return $this->redirectToCartOrigin($request);
    }

    /**
     * Kurangi 1 item produk dari keranjang sesi kasir.
     */
    public function decreaseCartItem(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $userId = $request->user()?->id;
        $this->cartService->decreaseItem($userId, $product);

        if ($request->expectsJson()) {
            return response()->json($this->buildLightweightCartPayload($userId, $product->id));
        }

        return $this->redirectToCartOrigin($request);
    }

    /**
     * Kosongkan seluruh item di keranjang sesi kasir.
     */
    public function clearCart(Request $request): RedirectResponse|JsonResponse
    {
        $userId = $request->user()?->id;
        $this->cartService->clearItems($userId);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['message' => 'Keranjang berhasil dikosongkan.'],
                $this->buildLightweightCartPayload($userId),
            ));
        }

        return redirect()->route('cashier.cart');
    }

    /**
     * Simpan pilihan pelanggan, tipe pesanan, dan metode pembayaran ke keranjang sesi.
     */
    public function updateCartPreferences(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'customer_type' => ['nullable', 'string', 'in:umum,registered'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'order_type' => ['nullable', 'string', 'in:direct,delivery'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'courier_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Kurir->value)],
            'payment_mode' => ['nullable', 'string', 'in:tunai,nontunai,kasbon,cod'],
            'non_tunai_method' => ['nullable', 'string', 'in:qris,transfer'],
            'due_date' => ['nullable', 'date'],
        ]);

        $userId = $request->user()?->id;
        $this->cartService->updatePreferences($userId, $validated);

        if ($request->expectsJson()) {
            return response()->json($this->buildLightweightCartPayload($userId));
        }

        $redirect = redirect()->route('cashier.cart');

        if ($request->boolean('keep_drawer_open')) {
            $redirect->with('open_customer_drawer', true);
        }

        return $redirect;
    }

    /**
     * Simpan pelanggan baru langsung dari drawer keranjang dan pilih untuk transaksi aktif.
     */
    public function storeQuickCustomer(Request $request): RedirectResponse|JsonResponse
    {
        $normalizedPhone = Customer::normalizePhone($request->input('phone'));
        $request->merge(['phone' => $normalizedPhone]);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'numeric', 'max:12', 'unique:customers,phone'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()
                ->route('cashier.cart')
                ->withErrors($validator)
                ->withInput()
                ->with('open_customer_drawer', true)
                ->with('open_quick_add', true);
        }

        $customer = Customer::create($validator->validated());

        $userId = $request->user()?->id;
        $this->cartService->updatePreferences($userId, [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                [
                    'message' => "Pelanggan '{$customer->name}' berhasil ditambahkan dan dipilih.",
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'initials' => $customer->initials(),
                        'phone' => $customer->phone,
                        'address' => $customer->address,
                    ],
                ],
                $this->buildLightweightCartPayload($userId),
            ), 201);
        }

        return redirect()
            ->route('cashier.cart')
            ->with('success', "Pelanggan '{$customer->name}' berhasil ditambahkan dan dipilih.");
    }

    /**
     * Tampilkan riwayat transaksi / nota kasir.
     */
    public function history(Request $request): View
    {
        Carbon::setLocale('id');
        $user = $request->user();
        $search = trim($request->string('search')->toString());
        $filter = match ($request->query('filter')) {
            'today', 'direct', 'kasbon' => (string) $request->query('filter'),
            default => 'all',
        };

        $baseQuery = Sale::query();
        if ($user?->isKasir()) {
            $baseQuery->where('user_id', $user->id);
        }

        $todaySalesQuery = (clone $baseQuery)->whereDate('created_at', Carbon::today());
        $todayCount = (clone $todaySalesQuery)->count();
        $todayTotal = (float) (clone $todaySalesQuery)->sum('total_amount');

        $filteredQuery = (clone $baseQuery)
            ->with(['customer', 'payments', 'saleDetails.product', 'delivery.courier'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filter === 'today') {
            $filteredQuery->whereDate('created_at', Carbon::today());
        } elseif ($filter === 'direct') {
            $filteredQuery->where('payment_type', PaymentType::Langsung);
        } elseif ($filter === 'kasbon') {
            $filteredQuery->where('payment_type', PaymentType::Kredit);
        }

        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $numericDigits = ltrim((string) preg_replace('/\D+/', '', $search), '0');

            $filteredQuery->where(function ($query) use ($term, $numericDigits): void {
                $query->whereRaw('LOWER(customer_name) LIKE ?', [$term])
                    ->orWhereHas('customer', function ($customerQuery) use ($term): void {
                        $customerQuery->whereRaw('LOWER(name) LIKE ?', [$term]);
                    });

                if ($numericDigits !== '') {
                    $query->orWhere('id', (int) $numericDigits);
                }
            });
        }

        $transactions = $filteredQuery
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Sale $sale): array => $sale->toSummaryPayload());

        $viewData = [
            'transactions' => $transactions,
            'todayCount' => $todayCount,
            'todayTotal' => $todayTotal,
            'search' => $search,
            'filter' => $filter,
        ];

        if ($request->header('X-Partial-Content') === '1') {
            return view('history.partials.results', $viewData);
        }

        return view('history.index', $viewData);
    }

    /**
     * Bangun payload ringkas keranjang sesi untuk respons JSON cepat tanpa query berlebih.
     *
     * @return array<string, mixed>
     */
    private function buildLightweightCartPayload(?int $userId, ?int $productId = null): array
    {
        $cartState = $this->cartService->getState($userId);
        $cartProductIds = array_map('intval', array_keys($cartState['items'] ?? []));

        $productsInCart = empty($cartProductIds)
            ? collect()
            : Product::where('is_active', true)->whereIn('id', $cartProductIds)->get();

        $cartSummary = $this->cartService->buildSummary($userId, $productsInCart);
        $cartState = $this->cartService->getState($userId);

        $selectedCustomer = null;
        if ($cartState['customer_type'] === 'registered' && ! empty($cartState['customer_id'])) {
            $customer = Customer::find((int) $cartState['customer_id']);
            if ($customer) {
                $selectedCustomer = [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'initials' => $customer->initials(),
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                ];
            }
        }

        $customerDisplayTitle = 'Pelanggan Umum';
        $customerDisplayInitials = 'UM';

        if ($selectedCustomer) {
            $customerDisplayTitle = $selectedCustomer['name'];
            $customerDisplayInitials = $selectedCustomer['initials'];
        } elseif (trim((string) $cartState['customer_name']) !== '') {
            $customerDisplayTitle = trim((string) $cartState['customer_name']);
            $customerDisplayInitials = Customer::makeInitials($customerDisplayTitle);
        }

        $nextSaleId = ((int) (Sale::max('id') ?? 0)) + 1;
        $nextNotaCode = '#KSR-'.str_pad((string) $nextSaleId, 4, '0', STR_PAD_LEFT);

        return [
            'product_id' => $productId,
            'product_qty' => $productId ? (int) ($cartSummary['cartQtyByProduct'][$productId] ?? 0) : null,
            'cartItems' => $cartSummary['cartItems'],
            'cartQtyByProduct' => $cartSummary['cartQtyByProduct'],
            'totalItemCount' => $cartSummary['totalItemCount'],
            'totalUniqueCount' => $cartSummary['totalUniqueCount'],
            'totalCartPrice' => $cartSummary['totalCartPrice'],
            'cartState' => $cartState,
            'selectedCustomer' => $selectedCustomer,
            'customerDisplayTitle' => $customerDisplayTitle,
            'customerDisplayInitials' => $customerDisplayInitials,
            'nextNotaCode' => $nextNotaCode,
        ];
    }

    /**
     * Arahkan kembali ke halaman asal (katalog kasir atau keranjang) setelah ubah keranjang.
     */
    private function redirectToCartOrigin(Request $request): RedirectResponse
    {
        if ($request->input('redirect_to') === 'cart') {
            return redirect()->route('cashier.cart');
        }

        $params = [];
        $search = trim($request->string('search')->toString());
        $categoryId = $request->string('category_id')->toString();

        if ($search !== '') {
            $params['search'] = $search;
        }

        if ($categoryId !== '' && $categoryId !== 'all') {
            $params['category_id'] = $categoryId;
        }

        return redirect()->route('cashier.index', $params);
    }

    /**
     * Proses transaksi penjualan kasir dan simpan ke database.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'redirect_to' => 'nullable|string|in:index,cart',
            'customer_type' => 'nullable|string|in:umum,registered',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'order_type' => 'required|string|in:direct,delivery',
            'delivery_address' => 'nullable|string|max:500',
            'courier_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Kurir->value)],
            'payment_type' => 'required|string|in:langsung,kredit',
            'is_cod' => 'nullable|boolean',
            'payment_method' => 'nullable|string|in:cash,transfer,qris',
            'paid_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $userId = Auth::id() ?? 1;
        $isCodRequest = $request->boolean('is_cod');

        $saleData = DB::transaction(function () use ($validated, $userId, $isCodRequest): array {
            $productIds = collect($validated['items'])->pluck('product_id');
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            $totalAmount = 0;
            $itemsDetail = [];

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak ditemukan.',
                    ]);
                }

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok untuk {$product->name} tidak mencukupi (sisa {$product->stock}).",
                    ]);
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

            $deliveryAddress = '';
            if ($orderTypeEnum === OrderType::Delivery) {
                $deliveryAddress = trim((string) ($validated['delivery_address'] ?? ''));
                if ($deliveryAddress === '' && $customerModel && $customerModel->address) {
                    $deliveryAddress = trim((string) $customerModel->address);
                }

                if ($deliveryAddress === '') {
                    throw ValidationException::withMessages([
                        'delivery_address' => 'Alamat pengiriman wajib diisi untuk pesanan antar kurir.',
                    ]);
                }
            }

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
                Delivery::create([
                    'sale_id' => $sale->id,
                    'courier_id' => $validated['courier_id'] ?? null,
                    'delivery_address' => $deliveryAddress,
                    'scheduled_at' => now(),
                    'status' => DeliveryStatus::Menunggu,
                ]);
            }

            // Catat Pembayaran jika Tunai/Langsung (kecuali COD yang ditagih kurir)
            $isCod = $orderTypeEnum === OrderType::Delivery && $paymentTypeEnum === PaymentType::Langsung && $isCodRequest;
            $paidAmount = ($paymentTypeEnum === PaymentType::Langsung && ! $isCod)
                ? (float) ($validated['paid_amount'] ?? $totalAmount)
                : 0.0;
            $change = ($paymentTypeEnum === PaymentType::Langsung && ! $isCod)
                ? max(0, $paidAmount - $totalAmount)
                : 0.0;

            $paymentMethodLabel = $isCod ? 'COD (Tagih Kurir)' : 'Kasbon';

            if ($paymentTypeEnum === PaymentType::Langsung && ! $isCod) {
                $paymentMethod = match ($validated['payment_method'] ?? 'cash') {
                    'transfer' => PaymentMethod::Transfer,
                    'qris' => PaymentMethod::Qris,
                    default => PaymentMethod::Cash,
                };

                $paymentMethodLabel = match ($paymentMethod) {
                    PaymentMethod::Transfer => 'Transfer Bank',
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

        $this->cartService->clear($request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Transaksi kasir berhasil diselesaikan!',
                'sale_receipt' => $saleData,
                'cart' => $this->buildLightweightCartPayload($request->user()?->id),
            ], 201);
        }

        $redirectRoute = ($validated['redirect_to'] ?? 'index') === 'cart'
            ? 'cashier.cart'
            : 'cashier.index';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Transaksi kasir berhasil diselesaikan!')
            ->with('sale_receipt', $saleData);
    }
}
