<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleDetail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KasbonController extends Controller
{
    /**
     * Tampilkan daftar kasbon pelanggan (belum lunas, jatuh tempo, dan lunas).
     */
    public function index(Request $request): View
    {
        $viewData = $this->buildIndexViewData($request);

        if ($request->header('X-Partial-Content') === '1') {
            return view('kasbon.partials.content', $viewData);
        }

        return view('kasbon.index', $viewData);
    }

    /**
     * Bangun seluruh data ringkasan dan daftar kasbon untuk halaman penuh maupun partial.
     *
     * @return array<string, mixed>
     */
    private function buildIndexViewData(Request $request, bool $ignoreFilters = false): array
    {
        Carbon::setLocale('id');
        $today = Carbon::today();

        $creditSales = Sale::with(['customer', 'payments', 'saleDetails.product'])
            ->where('payment_type', PaymentType::Kredit)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $unpaidSales = $creditSales->filter(fn (Sale $sale): bool => $sale->remainingDebt() > 0.0);
        $settledSales = $creditSales->filter(fn (Sale $sale): bool => $sale->remainingDebt() <= 0.0);

        $unpaidEntries = $unpaidSales
            ->groupBy(fn (Sale $sale): string => $sale->customer_id ? 'cust-'.$sale->customer_id : 'walkin-'.$sale->id)
            ->map(function (Collection $salesGroup, string $groupKey) use ($today): array {
                /** @var Sale $first */
                $first = $salesGroup->first();
                $customerName = $first->displayCustomerName();
                $initials = Customer::makeInitials($customerName);

                $earliestCreated = $salesGroup->sortBy('created_at')->first()->created_at;
                $remainingDebt = (float) $salesGroup->sum(fn (Sale $sale): float => $sale->remainingDebt());
                $totalOriginal = (float) $salesGroup->sum('total_amount');
                $paidTotal = (float) $salesGroup->sum(fn (Sale $sale): float => $sale->paidAmount());

                $salesWithDue = $salesGroup
                    ->filter(fn (Sale $sale): bool => $sale->due_date !== null)
                    ->sortBy(fn (Sale $sale): int => $sale->due_date->timestamp);

                $earliestDueSale = $salesWithDue->first();
                $earliestDueDate = $earliestDueSale?->due_date;
                $isOverdue = $salesGroup->contains(fn (Sale $sale): bool => $sale->isOverdue());
                $overdueDays = ($isOverdue && $earliestDueDate)
                    ? (int) $earliestDueDate->diffInDays($today)
                    : 0;

                if ($isOverdue && $earliestDueDate) {
                    $dueLabel = 'Lewat '.$overdueDays.' hari ('.$earliestDueDate->translatedFormat('j M').')';
                } elseif ($earliestDueDate && $earliestDueDate->isToday()) {
                    $dueLabel = 'Jatuh tempo hari ini ('.$earliestDueDate->translatedFormat('j M').')';
                } elseif ($earliestDueDate) {
                    $dueLabel = 'Jatuh tempo '.$earliestDueDate->translatedFormat('j M');
                } else {
                    $dueLabel = 'Tanpa batas tempo';
                }

                $orderedNotes = $salesGroup
                    ->sortBy(fn (Sale $sale): int => $sale->due_date?->timestamp ?? PHP_INT_MAX)
                    ->values();

                $notes = $orderedNotes->map(function (Sale $sale): array {
                    $itemsSummary = $sale->saleDetails
                        ->map(fn (SaleDetail $d): string => ($d->product?->name ?? 'Produk').' x'.$d->quantity)
                        ->take(3)
                        ->implode(', ');

                    if ($sale->saleDetails->count() > 3) {
                        $itemsSummary .= ' +'.($sale->saleDetails->count() - 3).' lainnya';
                    }

                    return [
                        'id' => $sale->id,
                        'nota_code' => $sale->notaCode(),
                        'date_label' => $sale->created_at->translatedFormat('d M Y, H:i').' WIB',
                        'due_label' => $sale->due_date ? $sale->due_date->translatedFormat('j M Y') : 'Tanpa tempo',
                        'is_overdue' => $sale->isOverdue(),
                        'total_amount' => (float) $sale->total_amount,
                        'paid_amount' => $sale->paidAmount(),
                        'remaining_debt' => $sale->remainingDebt(),
                        'items_summary' => $itemsSummary !== '' ? $itemsSummary : 'Catatan kasbon manual',
                    ];
                })->all();

                $paymentsHistory = $salesGroup
                    ->flatMap(fn (Sale $sale): Collection => $sale->payments)
                    ->sortByDesc('paid_at')
                    ->take(5)
                    ->map(fn (Payment $payment): array => [
                        'amount' => (float) $payment->amount,
                        'method' => match ($payment->payment_method) {
                            PaymentMethod::Qris => 'QRIS',
                            PaymentMethod::Transfer => 'Transfer',
                            default => 'Tunai',
                        },
                        'paid_at' => $payment->paid_at?->translatedFormat('d M Y, H:i').' WIB' ?? '-',
                        'notes' => $payment->notes,
                    ])->values()->all();

                return [
                    'group_key' => $groupKey,
                    'customer_id' => $first->customer_id,
                    'customer_name' => $customerName,
                    'initials' => $initials,
                    'phone' => $first->customer?->phone,
                    'notes_count' => $salesGroup->count(),
                    'since_label' => 'Sejak '.$earliestCreated->translatedFormat('j M'),
                    'remaining_debt' => $remainingDebt,
                    'total_original' => $totalOriginal,
                    'paid_total' => $paidTotal,
                    'due_label' => $dueLabel,
                    'is_overdue' => $isOverdue,
                    'status' => $isOverdue ? 'overdue' : 'unpaid',
                    'sort_due_ts' => $earliestDueDate?->timestamp ?? PHP_INT_MAX,
                    'sort_created_ts' => $earliestCreated->timestamp,
                    'sale_ids' => $orderedNotes->pluck('id')->all(),
                    'notes' => $notes,
                    'payments_history' => $paymentsHistory,
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['is_overdue'] !== $b['is_overdue']) {
                    return $a['is_overdue'] ? -1 : 1;
                }
                if ($a['sort_due_ts'] !== $b['sort_due_ts']) {
                    return $a['sort_due_ts'] <=> $b['sort_due_ts'];
                }

                return $a['sort_created_ts'] <=> $b['sort_created_ts'];
            })
            ->values();

        $settledEntries = $settledSales
            ->sortByDesc('created_at')
            ->map(function (Sale $sale): array {
                $customerName = $sale->displayCustomerName();
                $lastPayment = $sale->payments->sortByDesc('paid_at')->first();
                $settledAt = $lastPayment?->paid_at ?? $sale->updated_at ?? $sale->created_at;

                return [
                    'group_key' => 'settled-'.$sale->id,
                    'customer_id' => $sale->customer_id,
                    'customer_name' => $customerName,
                    'initials' => Customer::makeInitials($customerName),
                    'phone' => $sale->customer?->phone,
                    'notes_count' => 1,
                    'since_label' => $sale->notaCode().' • '.$sale->created_at->translatedFormat('d M Y, H:i').' WIB',
                    'remaining_debt' => 0.0,
                    'total_original' => (float) $sale->total_amount,
                    'paid_total' => $sale->paidAmount(),
                    'due_label' => 'Dilunasi '.$settledAt->translatedFormat('d M Y, H:i').' WIB',
                    'is_overdue' => false,
                    'status' => 'paid',
                    'sort_due_ts' => PHP_INT_MAX,
                    'sort_created_ts' => $sale->created_at->timestamp,
                    'sale_ids' => [$sale->id],
                    'notes' => [],
                    'payments_history' => $sale->payments->sortByDesc('paid_at')->map(fn (Payment $p): array => [
                        'amount' => (float) $p->amount,
                        'method' => match ($p->payment_method) {
                            PaymentMethod::Qris => 'QRIS',
                            PaymentMethod::Transfer => 'Transfer',
                            default => 'Tunai',
                        },
                        'paid_at' => $p->paid_at?->translatedFormat('d M Y, H:i').' WIB' ?? '-',
                        'notes' => $p->notes,
                    ])->values()->all(),
                ];
            })
            ->values();

        $allEntries = $unpaidEntries->concat($settledEntries)->values();

        $totalUnpaidKasbon = (float) $unpaidEntries->sum('remaining_debt');
        $unpaidCustomersCount = $unpaidEntries->count();
        $overdueCustomersCount = $unpaidEntries->where('is_overdue', true)->count();

        $customers = Customer::orderBy('name', 'asc')->get(['id', 'name', 'phone']);

        $filter = $ignoreFilters
            ? 'all'
            : match ($request->query('filter')) {
                'unpaid', 'overdue', 'paid' => (string) $request->query('filter'),
                default => 'all',
            };
        $search = $ignoreFilters ? '' : trim($request->string('search')->toString());

        $filteredEntries = $allEntries->filter(function (array $entry) use ($search, $filter): bool {
            if ($search !== '' && ! str_contains(mb_strtolower($entry['customer_name']), mb_strtolower($search))) {
                return false;
            }

            if ($filter === 'unpaid') {
                return in_array($entry['status'], ['unpaid', 'overdue'], true);
            }

            if ($filter !== 'all') {
                return $entry['status'] === $filter;
            }

            return true;
        })->values();

        return [
            'entries' => $filteredEntries,
            'totalUnpaidKasbon' => $totalUnpaidKasbon,
            'unpaidCustomersCount' => $unpaidCustomersCount,
            'overdueCustomersCount' => $overdueCustomersCount,
            'customers' => $customers,
            'filter' => $filter,
            'search' => $search,
            'defaultRecordedAt' => Carbon::now()->format('Y-m-d\TH:i'),
            'defaultDueDate' => $today->copy()->addDays(7)->toDateString(),
        ];
    }

    /**
     * Catat kasbon baru secara langsung (nominal utang pelanggan).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'customer_type' => ['required', 'string', 'in:registered,umum'],
            'customer_id' => ['required_if:customer_type,registered', 'nullable', 'exists:customers,id'],
            'customer_name' => ['required_if:customer_type,umum', 'nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:100'],
            'due_date' => ['nullable', 'date'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $userId = Auth::id() ?? 1;
        $recordedAt = ! empty($validated['recorded_at']) ? Carbon::parse($validated['recorded_at']) : now();

        DB::transaction(function () use ($validated, $userId, $recordedAt): void {
            $customerId = null;
            $customerName = trim((string) ($validated['customer_name'] ?? ''));

            if ($validated['customer_type'] === 'registered' && ! empty($validated['customer_id'])) {
                $customer = Customer::findOrFail($validated['customer_id']);
                $customerId = $customer->id;
                $customerName = $customer->name;
            }

            Sale::create([
                'user_id' => $userId,
                'customer_id' => $customerId,
                'customer_name' => $customerName !== '' ? $customerName : 'Pelanggan Kasbon',
                'order_type' => OrderType::Direct,
                'total_amount' => (float) $validated['amount'],
                'payment_type' => PaymentType::Kredit,
                'due_date' => $validated['due_date'] ?? null,
                'created_at' => $recordedAt,
            ]);
        });

        $message = 'Catatan kasbon Rp '.number_format((float) $validated['amount'], 0, ',', '.').' berhasil disimpan.';

        if ($request->expectsJson()) {
            $html = view('kasbon.partials.content', $this->buildIndexViewData($request, ignoreFilters: true))->render();

            return response()->json([
                'message' => $message,
                'html' => $html,
            ], 201);
        }

        return redirect()
            ->route('kasbon.index')
            ->with('success', $message);
    }

    /**
     * Catat pembayaran cicilan atau pelunasan kasbon (alokasi FIFO pada nota terpilih).
     */
    public function storePayment(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'sale_ids' => ['required', 'array', 'min:1'],
            'sale_ids.*' => ['required', 'integer', 'exists:sales,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'in:cash,transfer,qris'],
            'notes' => ['nullable', 'string', 'max:500'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $userId = Auth::id() ?? 1;
        $payAmount = (float) $validated['amount'];
        $paidAt = ! empty($validated['paid_at']) ? Carbon::parse($validated['paid_at']) : now();

        $paymentResult = DB::transaction(function () use ($validated, $userId, $payAmount, $paidAt): array {
            $sales = Sale::with('payments')
                ->whereIn('id', $validated['sale_ids'])
                ->where('payment_type', PaymentType::Kredit)
                ->lockForUpdate()
                ->get()
                ->sort(function (Sale $a, Sale $b): int {
                    $aDue = $a->due_date?->timestamp ?? PHP_INT_MAX;
                    $bDue = $b->due_date?->timestamp ?? PHP_INT_MAX;
                    if ($aDue !== $bDue) {
                        return $aDue <=> $bDue;
                    }

                    return $a->created_at->timestamp <=> $b->created_at->timestamp;
                })
                ->values();

            $totalRemaining = (float) $sales->sum(fn (Sale $sale): float => $sale->remainingDebt());

            if ($totalRemaining <= 0.0) {
                throw ValidationException::withMessages([
                    'amount' => 'Semua nota kasbon yang dipilih sudah lunas.',
                ]);
            }

            if ($payAmount > $totalRemaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa utang (Rp '.number_format($totalRemaining, 0, ',', '.').').',
                ]);
            }

            $methodEnum = match ($validated['payment_method']) {
                'transfer' => PaymentMethod::Transfer,
                'qris' => PaymentMethod::Qris,
                default => PaymentMethod::Cash,
            };

            $remainingToAllocate = $payAmount;

            foreach ($sales as $sale) {
                if ($remainingToAllocate <= 0.0) {
                    break;
                }

                $saleRemaining = $sale->remainingDebt();
                if ($saleRemaining <= 0.0) {
                    continue;
                }

                $allocated = min($saleRemaining, $remainingToAllocate);

                Payment::create([
                    'sale_id' => $sale->id,
                    'user_id' => $userId,
                    'amount' => $allocated,
                    'payment_method' => $methodEnum,
                    'paid_at' => $paidAt,
                    'notes' => $validated['notes'] ?: 'Pembayaran kasbon',
                    'created_at' => $paidAt,
                ]);

                $remainingToAllocate -= $allocated;
            }

            return [
                'paid_off' => ($totalRemaining - $payAmount) <= 0.0,
                'remaining_after' => max(0.0, $totalRemaining - $payAmount),
            ];
        });

        $message = $paymentResult['paid_off']
            ? 'Kasbon berhasil dilunasi sebesar Rp '.number_format($payAmount, 0, ',', '.').'!'
            : 'Pembayaran cicilan Rp '.number_format($payAmount, 0, ',', '.').' berhasil dicatat.';

        if ($request->expectsJson()) {
            $html = view('kasbon.partials.content', $this->buildIndexViewData($request, ignoreFilters: true))->render();

            return response()->json([
                'message' => $message,
                'html' => $html,
            ]);
        }

        return redirect()
            ->route('kasbon.index')
            ->with('success', $message);
    }
}
