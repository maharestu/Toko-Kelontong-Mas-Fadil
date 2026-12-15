@php
    $badgeColorResolver = static fn (string $filterKey): string => match ($filterKey) {
        'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
        'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'gagal' => 'bg-rose-50 text-rose-700 border-rose-100',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<!-- Subheader -->
<div class="flex items-center justify-between text-[11px] font-medium text-gray-500 px-0.5">
    <span>
        Menampilkan <span id="deliveries-visible-count" class="font-bold text-gray-800">{{ $deliveries->count() }}</span> dari {{ $counts['all'] }} pengiriman
    </span>
</div>

<!-- Daftar Kartu Pengiriman -->
<div id="deliveries-cards-list" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 sm:gap-3 {{ $deliveries->isNotEmpty() ? '' : 'hidden' }}">
    @foreach ($deliveries as $d)
        @php
            $paymentColorClass = match ($d['payment_status_label']) {
                'Sudah Lunas' => 'text-emerald-700',
                'Dicatat Kasbon' => 'text-amber-700',
                default => 'text-gray-500',
            };
        @endphp
        <button type="button" onclick="openDeliveryDrawer({{ $d['id'] }})"
            data-search-text="{{ mb_strtolower($d['resi_code'].' '.$d['customer_name'].' '.$d['address']) }}"
            class="js-delivery-card w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] hover:border-gray-200 text-left space-y-2 transition cursor-pointer">

            <!-- Baris 1: Kode Resi & Jam Target + Badge Status -->
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs text-gray-500 truncate">
                    <span class="font-bold text-[#173628]">{{ $d['resi_code'] }}</span>
                    <span class="mx-1">&bull;</span>
                    <span>{{ $d['time_meta_label'] }}</span>
                </p>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border shrink-0 {{ $badgeColorResolver($d['filter_key']) }}">
                    {{ $d['status_label'] }}
                </span>
            </div>

            <!-- Baris 2: Nama Penerima + Total Nominal -->
            <div class="flex items-baseline justify-between gap-3">
                <h3 class="text-sm font-bold text-gray-900 truncate">{{ $d['customer_name'] }}</h3>
                <span class="text-sm font-extrabold text-gray-900 tabular-nums shrink-0">
                    Rp {{ number_format($d['total_amount'], 0, ',', '.') }}
                </span>
            </div>

            <!-- Baris 3: Alamat + Keterangan Tagihan -->
            <div class="flex items-start justify-between gap-3 text-xs">
                <div class="flex items-start gap-1.5 text-gray-500 min-w-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mt-0.5 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span class="truncate">{{ $d['address'] }}</span>
                </div>
                <span class="text-[11px] font-medium shrink-0 {{ $paymentColorClass }}">
                    {{ $d['payment_status_label'] }}
                </span>
            </div>

            <!-- Baris 4: Ringkasan Barang -->
            <div class="flex items-center gap-1.5 text-[11px] text-gray-400 pt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
                <span>{{ $d['items_summary_label'] }}</span>
            </div>
        </button>
    @endforeach
</div>

<div id="deliveries-empty-state" class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1.5 {{ $deliveries->isEmpty() ? '' : 'hidden' }}">
    <p class="text-sm font-bold text-gray-700">Tidak ada pengiriman ditemukan</p>
    <p class="text-xs text-gray-400">Belum ada tugas pengiriman yang cocok dengan pencarian atau filter ini.</p>
</div>

<!-- Drawer: Detail Pengiriman -->
@include('deliveries.partials.detail-drawer', [
    'deliveries' => $deliveries,
    'badgeColorResolver' => $badgeColorResolver,
])
