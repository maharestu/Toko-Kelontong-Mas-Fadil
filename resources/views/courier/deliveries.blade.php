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

        <!-- 1. Sesi & Role Header -->
        <div class="flex items-center justify-between gap-2 pt-0.5">
            <div class="inline-flex items-center gap-2 bg-white border border-gray-200/80 rounded-full px-3 py-1.5 text-[11px] shadow-xs min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                <span class="text-gray-500 truncate">
                    Sesi: <span class="font-bold text-gray-900">{{ $shortName }}</span> <span class="text-gray-400">(Hanya tugas Anda)</span>
                </span>
            </div>

            <div class="inline-flex items-center gap-1.5 bg-white border border-gray-200/80 rounded-full px-3 py-1.5 text-[11px] font-bold text-gray-800 shadow-xs shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                    <path d="M15 18H9"/>
                    <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                    <circle cx="17" cy="18" r="2"/>
                    <circle cx="7" cy="18" r="2"/>
                </svg>
                <span>Role Kurir</span>
            </div>
        </div>

        <!-- Order Baru Belum Diambil (jika kasir membuat order antar tanpa kurir) -->
        @if ($unassignedDeliveries->isNotEmpty())
            <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-emerald-900 uppercase tracking-wider">
                        ORDER ANTAR BARU ({{ $unassignedDeliveries->count() }})
                    </span>
                    <span class="text-[10px] font-semibold text-emerald-700">Siap diambil</span>
                </div>
                <div class="space-y-2">
                    @foreach ($unassignedDeliveries as $unassigned)
                        <div class="bg-white rounded-xl p-3 border border-emerald-100 flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900 truncate">
                                    {{ $unassigned['resi_code'] }} &bull; {{ $unassigned['customer_name'] }}
                                </p>
                                <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $unassigned['address'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('courier.deliveries.claim', $unassigned['id']) }}" class="shrink-0">
                                @csrf
                                <button type="submit"
                                    class="bg-[#173628] hover:bg-[#10271c] active:scale-95 text-white text-[11px] font-bold px-3 py-1.5 rounded-xl transition cursor-pointer">
                                    Ambil Tugas
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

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

        <!-- 3. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            @php
                $deliveryFilters = [
                    'all' => "Semua ({$counts['all']})",
                    'disiapkan' => "Disiapkan ({$counts['disiapkan']})",
                    'diantar' => "Diantar ({$counts['diantar']})",
                    'terkirim' => "Terkirim ({$counts['terkirim']})",
                    'gagal' => "Gagal ({$counts['gagal']})",
                ];
            @endphp
            @foreach ($deliveryFilters as $key => $label)
                @php
                    $isActive = $filter === $key;
                    $params = array_filter([
                        'status' => $key !== 'all' ? $key : null,
                        'search' => $search !== '' ? $search : null,
                        'sort' => $sortBy !== 'nearest' ? $sortBy : null,
                    ]);
                @endphp
                <a href="{{ route('courier.deliveries.index', $params) }}"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer {{ $isActive ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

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
            <a href="{{ route('courier.deliveries.index', $sortParams) }}" class="font-semibold text-gray-500 hover:text-gray-900 cursor-pointer">
                Urutan: <span class="text-gray-800">{{ $sortLabel }}</span>
            </a>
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
        @foreach ($deliveries as $d)
            <div id="delivery-detail-drawer-{{ $d['id'] }}" class="js-delivery-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
                <div onclick="closeDeliveryDrawer({{ $d['id'] }})" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

                <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                    <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-gray-900">Detail {{ $d['resi_code'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $badgeColorResolver($d['filter_key']) }}">
                                {{ $d['status_label'] }}
                            </span>
                        </div>
                        <button type="button" onclick="closeDeliveryDrawer({{ $d['id'] }})" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-4 overflow-y-auto no-scrollbar space-y-3.5">
                        <div class="bg-gray-50 rounded-2xl p-3.5 border border-gray-100 space-y-2 text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Penerima</span>
                                <span class="font-bold text-gray-900 text-right">{{ $d['customer_name'] }}</span>
                            </div>
                            @if ($d['customer_phone'])
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500">Kontak</span>
                                    <a href="tel:{{ $d['customer_phone'] }}" class="font-semibold text-[#173628] underline">{{ $d['customer_phone'] }}</a>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500 shrink-0">Alamat</span>
                                <span class="font-semibold text-gray-800 text-right">{{ $d['address'] }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Jadwal</span>
                                <span class="font-semibold text-gray-800">{{ $d['scheduled_time'] }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Pembayaran</span>
                                <span class="font-bold text-[#173628]">{{ $d['payment_status_label'] }}</span>
                            </div>
                            @if ($d['delivery_notes'])
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500 shrink-0">Catatan</span>
                                    <span class="font-medium text-gray-700 text-right">{{ $d['delivery_notes'] }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rincian Produk</p>
                            <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                                @forelse ($d['items'] as $item)
                                    <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-900 truncate">{{ $item['name'] }}</p>
                                            <p class="text-[11px] text-gray-400">{{ $item['qty'] }} {{ $item['unit'] }} &times; Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                                        </div>
                                        <span class="font-bold text-gray-900 tabular-nums shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <div class="p-3 text-center text-[11px] text-gray-400">
                                        Tidak ada rincian produk tercatat.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        @if ($d['proof_photo_url'])
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Foto Bukti Pengiriman</p>
                                <img src="{{ $d['proof_photo_url'] }}" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-2xl border border-gray-100">
                            </div>
                        @endif

                        <div class="bg-[#173628] text-white rounded-2xl p-3.5 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] text-emerald-200/80 uppercase font-bold block">Total Tagihan</span>
                                <span class="text-lg font-extrabold tabular-nums">Rp {{ number_format($d['total_amount'], 0, ',', '.') }}</span>
                            </div>
                            <a href="{{ route('courier.status.index', ['delivery' => $d['id']]) }}"
                                class="bg-white text-[#173628] text-xs font-bold px-3.5 py-2.5 rounded-xl hover:bg-gray-100 transition shrink-0">
                                {{ $d['is_active'] ? 'Perbarui Status' : 'Lihat Status' }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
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
