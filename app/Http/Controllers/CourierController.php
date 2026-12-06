<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\UpdateDeliveryStatusRequest;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\SaleDetail;
use App\Models\User;
use App\Services\ImageService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function __construct(private ImageService $imageService) {}

    /**
     * Bangun ringkasan dan antrean halaman Home Kurir.
     *
     * @return array<string, mixed>
     */
    public function buildHomeData(User $user, Carbon $today, string $currentDateFormatted): array
    {
        Carbon::setLocale('id');

        $allDeliveries = Delivery::with(['sale.customer', 'sale.payments', 'sale.saleDetails.product'])
            ->forCourier($user->id)
            ->orderByRaw("CASE WHEN status = 'diantar' THEN 0 WHEN status = 'menunggu' THEN 1 WHEN status = 'selesai' THEN 2 ELSE 3 END")
            ->orderByRaw('COALESCE(scheduled_at, created_at) ASC')
            ->orderBy('id', 'asc')
            ->get();

        $todayScope = $allDeliveries->filter(function (Delivery $delivery) use ($today): bool {
            if (in_array($delivery->statusEnum(), [DeliveryStatus::Menunggu, DeliveryStatus::Diantar], true)) {
                return true;
            }

            if ($delivery->completed_at?->isSameDay($today)) {
                return true;
            }

            $referenceDate = $delivery->scheduled_at ?? $delivery->created_at;

            return $referenceDate?->isSameDay($today) ?? false;
        })->values();

        $disiapkanCount = $todayScope->filter(fn (Delivery $d): bool => $d->statusEnum() === DeliveryStatus::Menunggu)->count();
        $diantarCount = $todayScope->filter(fn (Delivery $d): bool => $d->statusEnum() === DeliveryStatus::Diantar)->count();
        $terkirimCount = $todayScope->filter(fn (Delivery $d): bool => $d->statusEnum() === DeliveryStatus::Selesai)->count();
        $gagalCount = $todayScope->filter(fn (Delivery $d): bool => $d->statusEnum() === DeliveryStatus::Dibatalkan)->count();

        $todayTotalCount = $disiapkanCount + $diantarCount + $terkirimCount;
        $todayRemainingCount = $disiapkanCount + $diantarCount;

        $cashSummary = $this->calculateTodayCashSummary($allDeliveries, $user->id, $today);

        $activeDeliveries = $allDeliveries->filter(
            fn (Delivery $d): bool => in_array($d->statusEnum(), [DeliveryStatus::Diantar, DeliveryStatus::Menunggu], true)
        )->values();

        $primaryDeliveryModel = $activeDeliveries->first();
        $primaryDelivery = $primaryDeliveryModel ? $this->mapDeliveryPayload($primaryDeliveryModel) : null;

        $queueSource = $activeDeliveries->count() > 1
            ? $activeDeliveries->slice(1)
            : $activeDeliveries;

        $queueDeliveries = $queueSource
            ->take(5)
            ->map(fn (Delivery $d): array => $this->mapDeliveryPayload($d))
            ->values()
            ->all();

        $unassignedCount = Delivery::whereNull('courier_id')
            ->where('status', DeliveryStatus::Menunggu->value)
            ->count();

        return [
            'user' => $user,
            'currentDateFormatted' => $currentDateFormatted,
            'todayTotalCount' => $todayTotalCount,
            'terkirimCount' => $terkirimCount,
            'todayRemainingCount' => $todayRemainingCount,
            'disiapkanCount' => $disiapkanCount,
            'diantarCount' => $diantarCount,
            'gagalCount' => $gagalCount,
            'todayCashCollected' => $cashSummary['collected'],
            'todayCashPendingDeposit' => $cashSummary['pending_deposit'],
            'primaryDelivery' => $primaryDelivery,
            'queueDeliveries' => $queueDeliveries,
            'unassignedCount' => $unassignedCount,
        ];
    }

    /**
     * Tampilkan daftar pengiriman milik kurir beserta filter, pencarian, dan order tersedia.
     */
    public function deliveries(Request $request): View
    {
        Carbon::setLocale('id');
        /** @var User $user */
        $user = $request->user();

        $deliveries = Delivery::with(['sale.customer', 'sale.payments', 'sale.saleDetails.product'])
            ->forCourier($user->id)
            ->orderByRaw("CASE WHEN status = 'diantar' THEN 0 WHEN status = 'menunggu' THEN 1 WHEN status = 'selesai' THEN 2 ELSE 3 END")
            ->orderByRaw('COALESCE(scheduled_at, created_at) ASC')
            ->orderBy('id', 'asc')
            ->get();

        $mappedDeliveries = $deliveries
            ->map(fn (Delivery $delivery): array => $this->mapDeliveryPayload($delivery))
            ->values();

        $counts = [
            'all' => $mappedDeliveries->count(),
            'disiapkan' => $mappedDeliveries->where('filter_key', 'disiapkan')->count(),
            'diantar' => $mappedDeliveries->where('filter_key', 'diantar')->count(),
            'terkirim' => $mappedDeliveries->where('filter_key', 'terkirim')->count(),
            'gagal' => $mappedDeliveries->where('filter_key', 'gagal')->count(),
        ];

        $unassignedDeliveries = Delivery::with(['sale.customer', 'sale.payments', 'sale.saleDetails.product'])
            ->whereNull('courier_id')
            ->where('status', DeliveryStatus::Menunggu->value)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn (Delivery $delivery): array => $this->mapDeliveryPayload($delivery))
            ->values();

        $filter = match ($request->query('status')) {
            'disiapkan', 'diantar', 'terkirim', 'gagal' => (string) $request->query('status'),
            default => 'all',
        };

        $search = trim($request->string('search')->toString());

        $sortBy = match ($request->query('sort')) {
            'newest', 'name' => (string) $request->query('sort'),
            default => 'nearest',
        };

        $filteredDeliveries = $mappedDeliveries->filter(function (array $d) use ($search, $filter): bool {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $hitResi = str_contains(mb_strtolower($d['resi_code']), $needle);
                $hitName = str_contains(mb_strtolower($d['customer_name']), $needle);
                $hitAddr = str_contains(mb_strtolower($d['address']), $needle);
                if (! $hitResi && ! $hitName && ! $hitAddr) {
                    return false;
                }
            }

            if ($filter !== 'all' && $d['filter_key'] !== $filter) {
                return false;
            }

            return true;
        });

        if ($sortBy === 'newest') {
            $filteredDeliveries = $filteredDeliveries->sort(
                fn (array $a, array $b): int => ($b['created_ts'] <=> $a['created_ts']) ?: ($b['id'] <=> $a['id'])
            );
        } elseif ($sortBy === 'name') {
            $filteredDeliveries = $filteredDeliveries->sort(
                fn (array $a, array $b): int => strnatcasecmp($a['customer_name'], $b['customer_name'])
            );
        }

        $sortLabel = match ($sortBy) {
            'newest' => 'Terbaru',
            'name' => 'Nama A-Z',
            default => 'Terdekat',
        };

        $nextSort = match ($sortBy) {
            'nearest' => 'newest',
            'newest' => 'name',
            default => 'nearest',
        };

        $shortName = $this->extractShortName($user->name);

        $viewData = [
            'user' => $user,
            'shortName' => $shortName,
            'deliveries' => $filteredDeliveries->values(),
            'unassignedDeliveries' => $unassignedDeliveries,
            'counts' => $counts,
            'filter' => $filter,
            'search' => $search,
            'sortBy' => $sortBy,
            'sortLabel' => $sortLabel,
            'nextSort' => $nextSort,
        ];

        if ($request->header('X-Partial-Content') === '1') {
            return view('deliveries.partials.list', $viewData);
        }

        return view('deliveries.index', $viewData);
    }

    /**
     * Ambil tugas pengiriman baru yang belum memiliki kurir.
     */
    public function claim(Request $request, Delivery $delivery): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $claimed = DB::transaction(function () use ($delivery, $user): bool {
            $locked = Delivery::whereKey($delivery->id)->lockForUpdate()->first();

            if (! $locked || $locked->courier_id !== null || $locked->statusEnum() !== DeliveryStatus::Menunggu) {
                return false;
            }

            $locked->courier_id = $user->id;
            $locked->save();

            return true;
        });

        if (! $claimed) {
            $errorMsg = 'Pengiriman ini sudah diambil kurir lain atau tidak lagi menunggu.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMsg], 422);
            }

            return redirect()
                ->route('courier.deliveries.index')
                ->with('error', $errorMsg);
        }

        $successMsg = "Pengiriman {$delivery->resiCode()} berhasil ditambahkan ke tugas Anda.";
        if ($request->expectsJson()) {
            return response()->json(['message' => $successMsg]);
        }

        return redirect()
            ->route('courier.deliveries.index')
            ->with('success', $successMsg);
    }

    /**
     * Tampilkan halaman pembaruan status pengiriman & konfirmasi status terbaru.
     */
    public function status(Request $request): View
    {
        Carbon::setLocale('id');
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today();

        $allDeliveries = Delivery::with(['sale.customer', 'sale.payments', 'sale.saleDetails.product'])
            ->forCourier($user->id)
            ->orderByRaw("CASE WHEN status = 'diantar' THEN 0 WHEN status = 'menunggu' THEN 1 WHEN status = 'selesai' THEN 2 ELSE 3 END")
            ->orderByRaw('COALESCE(scheduled_at, created_at) ASC')
            ->orderBy('id', 'asc')
            ->get();

        $requestedId = $request->integer('delivery');
        $selectedModel = null;

        if ($requestedId > 0) {
            $selectedModel = $allDeliveries->firstWhere('id', $requestedId);
            if (! $selectedModel && Delivery::whereKey($requestedId)->exists()) {
                abort(403, 'Anda tidak memiliki akses ke pengiriman ini.');
            }
        }

        if (! $selectedModel) {
            $selectedModel = $allDeliveries->firstWhere('status', DeliveryStatus::Diantar)
                ?? $allDeliveries->firstWhere('status', DeliveryStatus::Menunggu)
                ?? $allDeliveries->first();
        }

        $cashSummary = $this->calculateTodayCashSummary($allDeliveries, $user->id, $today);

        $receipt = session('updated_delivery_receipt');

        $viewData = [
            'user' => $user,
            'selectedDelivery' => $selectedModel ? $this->mapDeliveryPayload($selectedModel) : null,
            'allDeliveries' => $allDeliveries->map(fn (Delivery $d): array => $this->mapDeliveryPayload($d))->values()->all(),
            'receipt' => $receipt,
            'todayCashCollected' => $cashSummary['collected'],
            'todayCashPendingDeposit' => $cashSummary['pending_deposit'],
        ];

        if ($request->header('X-Partial-Content') === '1') {
            return view('status.partials.content', $viewData);
        }

        return view('status.index', $viewData);
    }

    /**
     * Simpan perubahan status pengiriman, bukti foto, dan penagihan tunai COD.
     */
    public function updateStatus(UpdateDeliveryStatusRequest $request, Delivery $delivery): RedirectResponse|JsonResponse
    {
        Carbon::setLocale('id');
        /** @var User $user */
        $user = $request->user();

        abort_unless($delivery->courier_id === $user->id, 403, 'Anda tidak memiliki akses ke pengiriman ini.');

        if (in_array($delivery->statusEnum(), [DeliveryStatus::Selesai, DeliveryStatus::Dibatalkan], true)) {
            $lockedMsg = 'Status pengiriman yang sudah selesai atau gagal tidak dapat diubah kembali.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $lockedMsg], 422);
            }

            return redirect()
                ->route('courier.status.index', ['delivery' => $delivery->id])
                ->with('error', $lockedMsg);
        }

        $validated = $request->validated();
        $action = $validated['action'];

        $receipt = DB::transaction(function () use ($request, $delivery, $user, $validated, $action): array {
            /** @var Delivery $locked */
            $locked = Delivery::with(['sale.customer', 'sale.payments'])
                ->whereKey($delivery->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sale = $locked->sale;
            $now = Carbon::now();

            if ($request->hasFile('proof_photo')) {
                if ($locked->proof_photo && Storage::disk('public')->exists($locked->proof_photo)) {
                    Storage::disk('public')->delete($locked->proof_photo);
                }

                $locked->proof_photo = $this->imageService->storeAsWebp($request->file('proof_photo'), 'deliveries', 'public');
            }

            $cashReceivedNow = 0.0;

            if ($action === 'diantar') {
                $locked->status = DeliveryStatus::Diantar;
                $locked->picked_up_at ??= $now;
                $locked->started_at ??= $now;
                if (! empty($validated['delivery_notes'])) {
                    $locked->delivery_notes = $validated['delivery_notes'];
                }
            } elseif ($action === 'tiba_di_lokasi') {
                $locked->status = DeliveryStatus::Diantar;
                $locked->picked_up_at ??= $now;
                $locked->started_at ??= $now;
                $locked->arrived_at ??= $now;
                if (! empty($validated['delivery_notes'])) {
                    $locked->delivery_notes = $validated['delivery_notes'];
                }
            } elseif ($action === 'terkirim') {
                $locked->status = DeliveryStatus::Selesai;
                $locked->picked_up_at ??= $now;
                $locked->started_at ??= $now;
                $locked->completed_at = $now;
                $locked->recipient_name = ! empty($validated['recipient_name'])
                    ? $validated['recipient_name']
                    : ($sale?->displayCustomerName() ?? 'Penerima');

                if (! empty($validated['delivery_notes'])) {
                    $locked->delivery_notes = $validated['delivery_notes'];
                }

                if ($sale && ! $sale->isCredit() && $sale->remainingDebt() > 0.0 && $request->boolean('cash_collected')) {
                    $collectAmount = $sale->remainingDebt();

                    if ($collectAmount > 0.0) {
                        Payment::create([
                            'sale_id' => $sale->id,
                            'user_id' => $user->id,
                            'amount' => $collectAmount,
                            'payment_method' => PaymentMethod::Cash,
                            'paid_at' => $now,
                            'notes' => 'COD diterima kurir '.$user->name,
                        ]);

                        $locked->cash_collected_amount = (float) $locked->cash_collected_amount + $collectAmount;
                        $cashReceivedNow = $collectAmount;
                    }
                }
            } elseif ($action === 'gagal') {
                $locked->status = DeliveryStatus::Dibatalkan;
                $locked->picked_up_at ??= $now;
                $locked->started_at ??= $now;
                $locked->completed_at = $now;
                $locked->delivery_notes = ! empty($validated['delivery_notes'])
                    ? $validated['delivery_notes']
                    : 'Penerima tidak ada / alamat tidak ditemukan';
            }

            $locked->save();
            $locked->refresh();
            $locked->load(['sale.customer', 'sale.payments', 'sale.saleDetails.product']);

            $headline = match ($action) {
                'diantar' => 'Pengiriman Dalam Perjalanan',
                'tiba_di_lokasi' => 'Kurir Tiba di Lokasi',
                'terkirim' => 'Pengiriman Terkirim',
                'gagal' => 'Pengiriman Gagal Dikirim',
            };

            $indonesianMonths = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $formattedTime = $now->day.' '.$indonesianMonths[$now->month].' '.$now->year.', '.$now->format('H:i').' WIB';

            return [
                'delivery_id' => $locked->id,
                'resi_code' => $locked->resiCode(),
                'action' => $action,
                'headline' => $headline,
                'status_label' => $locked->statusLabel(),
                'status_value' => $locked->statusEnum()->value,
                'time_label' => $formattedTime,
                'courier_name' => $user->name,
                'recipient_name' => $locked->recipient_name ?: ($locked->sale?->displayCustomerName() ?? 'Pelanggan'),
                'address' => $locked->delivery_address,
                'has_photo' => $locked->proof_photo !== null,
                'photo_url' => $locked->proofPhotoUrl(),
                'notes' => $locked->delivery_notes,
                'cash_received' => $cashReceivedNow,
                'payment_status_label' => $locked->paymentStatusLabel(),
                'total_amount' => (float) ($locked->sale?->total_amount ?? 0),
            ];
        });

        if ($request->expectsJson()) {
            $today = Carbon::today();
            $allDeliveries = Delivery::with(['sale.customer', 'sale.payments', 'sale.saleDetails.product'])
                ->forCourier($user->id)
                ->orderByRaw("CASE WHEN status = 'diantar' THEN 0 WHEN status = 'menunggu' THEN 1 WHEN status = 'selesai' THEN 2 ELSE 3 END")
                ->orderByRaw('COALESCE(scheduled_at, created_at) ASC')
                ->orderBy('id', 'asc')
                ->get();

            $cashSummary = $this->calculateTodayCashSummary($allDeliveries, $user->id, $today);
            $mappedAll = $allDeliveries->map(fn (Delivery $d): array => $this->mapDeliveryPayload($d))->values()->all();
            $selectedPayload = collect($mappedAll)->firstWhere('id', $delivery->id);

            $html = view('status.partials.content', [
                'user' => $user,
                'selectedDelivery' => $selectedPayload,
                'allDeliveries' => $mappedAll,
                'receipt' => $receipt,
                'todayCashCollected' => $cashSummary['collected'],
                'todayCashPendingDeposit' => $cashSummary['pending_deposit'],
            ])->render();

            return response()->json([
                'message' => $receipt['headline'].' berhasil disimpan.',
                'receipt' => $receipt,
                'todayCashCollected' => $cashSummary['collected'],
                'todayCashPendingDeposit' => $cashSummary['pending_deposit'],
                'html' => $html,
            ]);
        }

        return redirect()
            ->route('courier.status.index', ['delivery' => $delivery->id])
            ->with('updated_delivery_receipt', $receipt);
    }

    /**
     * Tandai seluruh uang tunai COD hari ini telah disetor ke kasir.
     */
    public function depositCash(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today();

        $depositedCount = DB::transaction(function () use ($user, $today): int {
            $deliveries = Delivery::forCourier($user->id)
                ->where('status', DeliveryStatus::Selesai->value)
                ->where('cash_collected_amount', '>', 0)
                ->whereNull('cash_deposited_at')
                ->whereDate('completed_at', $today)
                ->lockForUpdate()
                ->get();

            $now = Carbon::now();
            foreach ($deliveries as $delivery) {
                $delivery->cash_deposited_at = $now;
                $delivery->save();
            }

            return $deliveries->count();
        });

        if ($depositedCount === 0) {
            $emptyMsg = 'Tidak ada setoran tunai tertunda untuk hari ini.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $emptyMsg], 422);
            }

            return redirect()
                ->back()
                ->with('error', $emptyMsg);
        }

        $successMsg = 'Setoran tunai hari ini berhasil dikonfirmasi telah diserahkan ke kasir.';
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMsg,
                'depositedCount' => $depositedCount,
                'todayCashPendingDeposit' => 0.0,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $successMsg);
    }

    /**
     * Hitung total uang tunai yang dikumpulkan kurir hari ini dan sisa yang belum disetor.
     *
     * @param  Collection<int, Delivery>  $deliveries
     * @return array{collected: float, pending_deposit: float}
     */
    private function calculateTodayCashSummary(Collection $deliveries, int $courierId, Carbon $today): array
    {
        $collected = 0.0;
        $pendingDeposit = 0.0;

        foreach ($deliveries as $delivery) {
            if ($delivery->statusEnum() !== DeliveryStatus::Selesai || ! $delivery->completed_at?->isSameDay($today)) {
                continue;
            }

            $cashAmount = (float) $delivery->cash_collected_amount;

            if ($cashAmount <= 0.0 && $delivery->sale) {
                $cashAmount = (float) $delivery->sale->payments
                    ->filter(fn (Payment $p): bool => $p->user_id === $courierId
                        && $p->payment_method === PaymentMethod::Cash
                        && ($p->paid_at?->isSameDay($today) ?? false))
                    ->sum('amount');
            }

            if ($cashAmount <= 0.0) {
                continue;
            }

            $collected += $cashAmount;

            if ($delivery->cash_deposited_at === null) {
                $pendingDeposit += $cashAmount;
            }
        }

        return [
            'collected' => $collected,
            'pending_deposit' => $pendingDeposit,
        ];
    }

    /**
     * Format entitas Delivery untuk kebutuhan tampilan daftar, antrean, detail, dan status.
     *
     * @return array<string, mixed>
     */
    private function mapDeliveryPayload(Delivery $delivery): array
    {
        $sale = $delivery->sale;
        $statusEnum = $delivery->statusEnum();
        $scheduledTime = $delivery->scheduled_at ?? $delivery->created_at;

        $timeMetaLabel = match ($statusEnum) {
            DeliveryStatus::Selesai => 'Selesai '.($delivery->completed_at?->format('H:i') ?? '-'),
            DeliveryStatus::Dibatalkan => 'Gagal '.($delivery->completed_at?->format('H:i') ?? '-'),
            default => 'Target '.($scheduledTime?->format('H:i') ?? '-'),
        };

        $items = $sale?->saleDetails?->map(fn (SaleDetail $d): array => [
            'name' => $d->product?->name ?? 'Produk',
            'unit' => $d->product?->unit ?? 'pcs',
            'qty' => (int) $d->quantity,
            'price' => (float) $d->selling_price_snapshot,
            'subtotal' => (float) $d->subtotal,
        ])->values()->all() ?? [];

        $uniqueTypes = count($items);
        $totalQty = array_sum(array_column($items, 'qty'));

        $customerDisplay = $sale?->displayCustomerName() ?? 'Pelanggan';
        $customerPhone = $sale?->customer?->phone;

        $preparedTime = $delivery->created_at?->format('H:i') ?? '-';
        $pickedUpTime = ($delivery->picked_up_at ?? $delivery->started_at)?->format('H:i') ?? '-';
        $inTransitTime = ($delivery->arrived_at ?? $delivery->started_at ?? $delivery->picked_up_at)?->format('H:i') ?? '-';
        $completedTime = $delivery->completed_at?->format('H:i') ?? '-';

        $stepLevel = match (true) {
            $statusEnum === DeliveryStatus::Selesai => 4,
            $statusEnum === DeliveryStatus::Dibatalkan => 4,
            $statusEnum === DeliveryStatus::Diantar && $delivery->arrived_at !== null => 3,
            $statusEnum === DeliveryStatus::Diantar => 3,
            default => 1,
        };

        return [
            'id' => $delivery->id,
            'sale_id' => $delivery->sale_id,
            'resi_code' => $delivery->resiCode(),
            'resi_filename' => ltrim($delivery->resiCode(), '#').'_bukti.jpg',
            'customer_name' => $customerDisplay,
            'customer_phone' => $customerPhone,
            'address' => $delivery->delivery_address,
            'status_value' => $statusEnum->value,
            'status_label' => $delivery->statusLabel(),
            'filter_key' => $delivery->filterKey(),
            'is_active' => in_array($statusEnum, [DeliveryStatus::Menunggu, DeliveryStatus::Diantar], true),
            'is_arrived' => $delivery->arrived_at !== null,
            'scheduled_time' => ($scheduledTime?->format('H:i') ?? '-').' WIB',
            'scheduled_ts' => $scheduledTime?->timestamp ?? 0,
            'created_ts' => $delivery->created_at?->timestamp ?? 0,
            'time_meta_label' => $timeMetaLabel,
            'total_amount' => (float) ($sale?->total_amount ?? 0),
            'payment_status_label' => $delivery->paymentStatusLabel(),
            'queue_payment_badge' => $delivery->queuePaymentBadge(),
            'requires_cash_collection' => $delivery->requiresCashCollection(),
            'is_credit' => $sale?->isCredit() ?? false,
            'is_paid_off' => $sale ? $sale->remainingDebt() <= 0.0 : false,
            'items' => $items,
            'items_summary_label' => $uniqueTypes.' Jenis Produk ('.$totalQty.' Item)',
            'recipient_name' => $delivery->recipient_name ?: $customerDisplay,
            'proof_photo_url' => $delivery->proofPhotoUrl(),
            'delivery_notes' => $delivery->delivery_notes,
            'cash_collected_amount' => (float) $delivery->cash_collected_amount,
            'step_level' => $stepLevel,
            'steps' => [
                ['label' => 'Disiapkan', 'time' => $preparedTime, 'done' => $stepLevel >= 1, 'current' => $stepLevel === 1],
                ['label' => 'Diambil', 'time' => $pickedUpTime, 'done' => $stepLevel >= 2, 'current' => false],
                ['label' => $delivery->arrived_at ? 'Tiba di Lokasi' : 'Dalam Perjalanan', 'time' => $inTransitTime, 'done' => $stepLevel >= 3, 'current' => $stepLevel === 3],
                ['label' => $statusEnum === DeliveryStatus::Dibatalkan ? 'Gagal' : 'Terkirim', 'time' => $completedTime, 'done' => $stepLevel >= 4, 'current' => false],
            ],
        ];
    }

    private function extractShortName(string $fullName): string
    {
        $cleaned = trim((string) preg_replace('/\s*\([^)]*\)\s*/', ' ', $fullName));
        $parts = preg_split('/\s+/', $cleaned) ?: [];

        return $parts[0] ?: $fullName;
    }
}
