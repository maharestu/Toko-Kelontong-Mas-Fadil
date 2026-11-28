<x-app-layout :title="'Daftar Pengiriman - '.config('app.name')" active="pengiriman">
    <div x-data="{
        search: @js($initialSearch),
        filter: @js($initialFilter),
        sortBy: 'nearest',
        deliveries: {{ Js::from($deliveries) }},
        selectedDelivery: null,

        get sortLabel() {
            if (this.sortBy === 'newest') return 'Terbaru';
            if (this.sortBy === 'name') return 'Nama A-Z';
            return 'Terdekat';
        },

        cycleSort() {
            const order = ['nearest', 'newest', 'name'];
            const idx = order.indexOf(this.sortBy);
            this.sortBy = order[(idx + 1) % order.length];
        },

        get filteredDeliveries() {
            const q = this.search.toLowerCase().trim();
            const list = this.deliveries.filter(d => {
                if (q) {
                    const hitResi = d.resi_code.toLowerCase().includes(q);
                    const hitName = d.customer_name.toLowerCase().includes(q);
                    const hitAddr = d.address.toLowerCase().includes(q);
                    if (!hitResi && !hitName && !hitAddr) return false;
                }
                if (this.filter !== 'all') {
                    return d.filter_key === this.filter;
                }
                return true;
            });

            if (this.sortBy === 'newest') {
                return [...list].sort((a, b) => b.created_ts - a.created_ts || b.id - a.id);
            }
            if (this.sortBy === 'name') {
                return [...list].sort((a, b) => a.customer_name.localeCompare(b.customer_name));
            }
            return list;
        },

        statusBadgeClasses(filterKey) {
            if (filterKey === 'diantar') return 'bg-amber-50 text-amber-800 border-amber-200/70';
            if (filterKey === 'terkirim') return 'bg-emerald-50 text-emerald-700 border-emerald-100';
            if (filterKey === 'gagal') return 'bg-rose-50 text-rose-700 border-rose-100';
            return 'bg-gray-100 text-gray-700 border-gray-200';
        },

        formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID').format(Number(amount) || 0);
        }
    }" class="p-4 sm:p-5 space-y-4">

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
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" x-model="search" placeholder="Cari resi #KRM / nama penerima..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium">
            <button type="button" x-show="search.length > 0" x-cloak @click="search = ''"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <!-- 3. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            <button type="button" @click="filter = 'all'"
                :class="filter === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Semua ({{ $counts['all'] }})
            </button>
            <button type="button" @click="filter = 'disiapkan'"
                :class="filter === 'disiapkan' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Disiapkan ({{ $counts['disiapkan'] }})
            </button>
            <button type="button" @click="filter = 'diantar'"
                :class="filter === 'diantar' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Diantar ({{ $counts['diantar'] }})
            </button>
            <button type="button" @click="filter = 'terkirim'"
                :class="filter === 'terkirim' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Terkirim ({{ $counts['terkirim'] }})
            </button>
            <button type="button" @click="filter = 'gagal'"
                :class="filter === 'gagal' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Gagal ({{ $counts['gagal'] }})
            </button>
        </div>

        <!-- 4. Subheader & Sort -->
        <div class="flex items-center justify-between text-[11px] font-medium text-gray-500 px-0.5">
            <span>
                Menampilkan <span class="font-bold text-gray-800" x-text="filteredDeliveries.length"></span> dari {{ $counts['all'] }} pengiriman
            </span>
            <button type="button" @click="cycleSort()" class="font-semibold text-gray-500 hover:text-gray-900 cursor-pointer">
                Urutan: <span class="text-gray-800" x-text="sortLabel"></span>
            </button>
        </div>

        <!-- 5. Daftar Kartu Pengiriman -->
        <div class="space-y-2.5">
            <template x-for="d in filteredDeliveries" :key="d.id">
                <button type="button" @click="selectedDelivery = d"
                    class="w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] hover:border-gray-200 text-left space-y-2 transition cursor-pointer">

                    <!-- Baris 1: Kode Resi & Jam Target + Badge Status -->
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs text-gray-500 truncate">
                            <span class="font-bold text-[#173628]" x-text="d.resi_code"></span>
                            <span class="mx-1">&bull;</span>
                            <span x-text="d.time_meta_label"></span>
                        </p>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border shrink-0"
                            :class="statusBadgeClasses(d.filter_key)"
                            x-text="d.status_label"></span>
                    </div>

                    <!-- Baris 2: Nama Penerima + Total Nominal -->
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="text-sm font-bold text-gray-900 truncate" x-text="d.customer_name"></h3>
                        <span class="text-sm font-extrabold text-gray-900 tabular-nums shrink-0"
                            x-text="'Rp ' + formatRupiah(d.total_amount)"></span>
                    </div>

                    <!-- Baris 3: Alamat + Keterangan Tagihan -->
                    <div class="flex items-start justify-between gap-3 text-xs">
                        <div class="flex items-start gap-1.5 text-gray-500 min-w-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mt-0.5 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span class="truncate" x-text="d.address"></span>
                        </div>
                        <span class="text-[11px] font-medium shrink-0"
                            :class="d.payment_status_label === 'Sudah Lunas' ? 'text-emerald-700' : (d.payment_status_label === 'Dicatat Kasbon' ? 'text-amber-700' : 'text-gray-500')"
                            x-text="d.payment_status_label"></span>
                    </div>

                    <!-- Baris 4: Ringkasan Barang -->
                    <div class="flex items-center gap-1.5 text-[11px] text-gray-400 pt-0.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                            <path d="m3.3 7 8.7 5 8.7-5"/>
                            <path d="M12 22V12"/>
                        </svg>
                        <span x-text="d.items_summary_label"></span>
                    </div>
                </button>
            </template>

            <div x-show="filteredDeliveries.length === 0" x-cloak class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1.5">
                <p class="text-sm font-bold text-gray-700">Tidak ada pengiriman ditemukan</p>
                <p class="text-xs text-gray-400">Belum ada tugas pengiriman yang cocok dengan pencarian atau filter ini.</p>
            </div>
        </div>

        <!-- Drawer: Detail Pengiriman -->
        <div x-show="selectedDelivery !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="selectedDelivery !== null" x-transition.opacity @click="selectedDelivery = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-gray-900" x-text="selectedDelivery ? 'Detail ' + selectedDelivery.resi_code : ''"></h3>
                        <template x-if="selectedDelivery">
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border"
                                :class="statusBadgeClasses(selectedDelivery.filter_key)"
                                x-text="selectedDelivery.status_label"></span>
                        </template>
                    </div>
                    <button type="button" @click="selectedDelivery = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <template x-if="selectedDelivery">
                    <div class="p-4 overflow-y-auto no-scrollbar space-y-3.5">
                        <div class="bg-gray-50 rounded-2xl p-3.5 border border-gray-100 space-y-2 text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Penerima</span>
                                <span class="font-bold text-gray-900 text-right" x-text="selectedDelivery.customer_name"></span>
                            </div>
                            <template x-if="selectedDelivery.customer_phone">
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500">Kontak</span>
                                    <a :href="'tel:' + selectedDelivery.customer_phone" class="font-semibold text-[#173628] underline" x-text="selectedDelivery.customer_phone"></a>
                                </div>
                            </template>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500 shrink-0">Alamat</span>
                                <span class="font-semibold text-gray-800 text-right" x-text="selectedDelivery.address"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Jadwal</span>
                                <span class="font-semibold text-gray-800" x-text="selectedDelivery.scheduled_time"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Pembayaran</span>
                                <span class="font-bold text-[#173628]" x-text="selectedDelivery.payment_status_label"></span>
                            </div>
                            <template x-if="selectedDelivery.delivery_notes">
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-500 shrink-0">Catatan</span>
                                    <span class="font-medium text-gray-700 text-right" x-text="selectedDelivery.delivery_notes"></span>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-1.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rincian Produk</p>
                            <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                                <template x-for="(item, idx) in selectedDelivery.items" :key="idx">
                                    <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-900 truncate" x-text="item.name"></p>
                                            <p class="text-[11px] text-gray-400" x-text="item.qty + ' ' + item.unit + ' × Rp ' + formatRupiah(item.price)"></p>
                                        </div>
                                        <span class="font-bold text-gray-900 tabular-nums shrink-0" x-text="'Rp ' + formatRupiah(item.subtotal)"></span>
                                    </div>
                                </template>
                                <div x-show="selectedDelivery.items.length === 0" class="p-3 text-center text-[11px] text-gray-400">
                                    Tidak ada rincian produk tercatat.
                                </div>
                            </div>
                        </div>

                        <template x-if="selectedDelivery.proof_photo_url">
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Foto Bukti Pengiriman</p>
                                <img :src="selectedDelivery.proof_photo_url" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-2xl border border-gray-100">
                            </div>
                        </template>

                        <div class="bg-[#173628] text-white rounded-2xl p-3.5 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] text-emerald-200/80 uppercase font-bold block">Total Tagihan</span>
                                <span class="text-lg font-extrabold tabular-nums" x-text="'Rp ' + formatRupiah(selectedDelivery.total_amount)"></span>
                            </div>
                            <a :href="'{{ route('courier.status.index') }}?delivery=' + selectedDelivery.id"
                                class="bg-white text-[#173628] text-xs font-bold px-3.5 py-2.5 rounded-xl hover:bg-gray-100 transition shrink-0">
                                <span x-text="selectedDelivery.is_active ? 'Perbarui Status' : 'Lihat Status'"></span>
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-app-layout>
