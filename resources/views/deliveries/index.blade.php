<x-app-layout :title="'Daftar Pengiriman - '.config('app.name')" active="pengiriman">
    @php
        $badgeColorResolver = static fn (string $filterKey): string => match ($filterKey) {
            'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
            'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            'gagal' => 'bg-rose-50 text-rose-700 border-rose-100',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    @endphp

    <div class="p-4 sm:p-5 space-y-4">
        <!-- 1. Header Judul & Status Kurir -->
            <div class="flex items-center justify-between pt-0.5">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">Daftar Pengiriman</h1>
                </div>
            </div>

        <!-- 2. Search Bar -->
        <form action="{{ route('courier.deliveries.index') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="status" value="{{ $filter }}">
            @endif
            @if ($sortBy !== 'nearest')
                <input type="hidden" name="sort" value="{{ $sortBy }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari resi #KRM / nama penerima..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium">
            @if ($search !== '')
                <a href="{{ route('courier.deliveries.index', array_filter(['status' => $filter !== 'all' ? $filter : null, 'sort' => $sortBy !== 'nearest' ? $sortBy : null])) }}"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer" aria-label="Hapus pencarian">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </a>
            @endif
        </form>

        <!-- 4. Subheader & Sort -->
        @php
            $sortParams = array_filter([
                'status' => $filter !== 'all' ? $filter : null,
                'search' => $search !== '' ? $search : null,
                'sort' => $nextSort !== 'nearest' ? $nextSort : null,
            ]);
        @endphp
        <div class="flex items-center justify-between text-[11px] font-medium text-gray-500 px-0.5">
            <span>
                Menampilkan <span class="font-bold text-gray-800">{{ $deliveries->count() }}</span> dari {{ $counts['all'] }} pengiriman
            </span>
        </div>

        <!-- 5. Daftar Kartu Pengiriman -->
        <div class="space-y-2.5">
            @forelse ($deliveries as $d)
                @php
                    $paymentColorClass = match ($d['payment_status_label']) {
                        'Sudah Lunas' => 'text-emerald-700',
                        'Dicatat Kasbon' => 'text-amber-700',
                        default => 'text-gray-500',
                    };
                @endphp
                <button type="button" onclick="openDeliveryDrawer({{ $d['id'] }})"
                    class="w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] hover:border-gray-200 text-left space-y-2 transition cursor-pointer">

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
            @empty
                <div class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1.5">
                    <p class="text-sm font-bold text-gray-700">Tidak ada pengiriman ditemukan</p>
                    <p class="text-xs text-gray-400">Belum ada tugas pengiriman yang cocok dengan pencarian atau filter ini.</p>
                </div>
            @endforelse
        </div>

        <!-- Drawer: Detail Pengiriman -->
        @include('deliveries.partials.detail-drawer', [
            'deliveries' => $deliveries,
            'badgeColorResolver' => $badgeColorResolver,
        ])
    </div>

    @push('scripts')
        <script>
            function openDeliveryDrawer(id) {
                const drawer = document.getElementById(`delivery-detail-drawer-${id}`);
                if (drawer) drawer.classList.remove('hidden');
            }

            function closeDeliveryDrawer(id) {
                const drawer = document.getElementById(`delivery-detail-drawer-${id}`);
                if (drawer) drawer.classList.add('hidden');
            }

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    document.querySelectorAll('.js-delivery-drawer').forEach((el) => el.classList.add('hidden'));
                }
            });
        </script>
    @endpush
</x-app-layout>
