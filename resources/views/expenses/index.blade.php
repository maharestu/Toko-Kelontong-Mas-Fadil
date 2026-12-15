<x-app-layout :title="'Modal & Pengeluaran - '.config('app.name')" active="lainnya">
    <div x-data="{
        search: '',
        filter: @js($initialFilter),
        dateFilter: 'all',
        customDate: '',
        customMonth: '',
        sortDesc: true,
        entries: {{ Js::from($entries) }},
        todayDate: '{{ now()->format('Y-m-d') }}',
        currentMonth: '{{ now()->format('Y-m') }}',

        matchesDate(e) {
            if (this.dateFilter === 'all') return true;
            if (this.dateFilter === 'today') return e.raw_date === this.todayDate;
            if (this.dateFilter === 'month') return e.raw_month === this.currentMonth;
            if (this.dateFilter === 'custom_month' && this.customMonth) return e.raw_month === this.customMonth;
            if (this.dateFilter === 'custom_date' && this.customDate) return e.raw_date === this.customDate;
            return true;
        },

        get periodEntries() {
            return this.entries.filter(e => this.matchesDate(e));
        },

        get totalPeriodModal() {
            return this.periodEntries
                .filter(e => e.type === 'modal')
                .reduce((sum, e) => sum + Number(e.amount || 0), 0);
        },

        get totalPeriodPengeluaran() {
            return this.periodEntries
                .filter(e => e.type === 'pengeluaran')
                .reduce((sum, e) => sum + Number(e.amount || 0), 0);
        },

        get sisaModalPeriod() {
            return this.totalPeriodModal - this.totalPeriodPengeluaran;
        },

        get filteredEntries() {
            const q = this.search.toLowerCase().trim();
            let list = this.periodEntries.filter(e => {
                if (q) {
                    const matchCode = (e.code || '').toLowerCase().includes(q);
                    const matchCat = (e.category || '').toLowerCase().includes(q);
                    const matchNotes = (e.notes || '').toLowerCase().includes(q);
                    const matchSource = (e.source_account || '').toLowerCase().includes(q);
                    if (!matchCode && !matchCat && !matchNotes && !matchSource) return false;
                }
                if (this.filter === 'modal') return e.type === 'modal';
                if (this.filter === 'pengeluaran') return e.type === 'pengeluaran';
                if (this.filter === 'operasional') return e.type === 'pengeluaran' && e.source === 'manual';
                return true;
            });

            return [...list].sort((a, b) => this.sortDesc ? (b.sort_ts - a.sort_ts) : (a.sort_ts - b.sort_ts));
        },

        formatCustomDateLabel() {
            if (!this.customDate) return 'Pilih Hari';
            const parts = this.customDate.split('-');
            return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : this.customDate;
        },

        formatCustomMonthLabel() {
            if (!this.customMonth) return 'Pilih Bulan';
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const parts = this.customMonth.split('-');
            if (parts.length === 2) {
                const idx = parseInt(parts[1], 10) - 1;
                return `${months[idx] || parts[1]} ${parts[0]}`;
            }
            return this.customMonth;
        },

        get periodLabel() {
            if (this.dateFilter === 'today') return 'Hari Ini';
            if (this.dateFilter === 'month') return 'Bulan Ini';
            if (this.dateFilter === 'custom_month' && this.customMonth) return this.formatCustomMonthLabel();
            if (this.dateFilter === 'custom_date' && this.customDate) return this.formatCustomDateLabel();
            return 'Semua Waktu';
        },

        formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID').format(Math.abs(Number(amount) || 0));
        }
    }" class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5">

        <!-- 1. Header & Breadcrumb -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#173628] hover:text-[#10271c] transition mb-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M12 2 2 7h20Z"/>
                </svg>
                <span>Keuangan</span>
            </a>

            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Modal &amp; Pengeluaran</h1>
            <p class="text-xs text-gray-500 font-medium mt-0.5 leading-relaxed">Kelola suntikan modal usaha dan catat biaya operasional harian.</p>
        </div>

        <!-- 2. Full-Width CTA Button -->
        <a href="{{ route('expenses.create') }}"
           class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-sm transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Catat Modal / Pengeluaran</span>
        </a>

        <!-- 3. Hero Summary Card (Dark Green Project Signature) -->
        <div class="bg-[#173628] text-white rounded-2xl p-4 sm:p-5 shadow-[0_2px_10px_rgba(18,59,40,0.18)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold text-emerald-100/80 uppercase tracking-wider truncate">
                        TOTAL SISA MODAL BERSIH
                    </span>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-white/10 text-emerald-100 border border-white/15 shrink-0 tabular-nums"
                      x-text="periodEntries.length + ' Catatan • ' + periodLabel">
                </span>
            </div>

            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums"
                      :class="sisaModalPeriod < 0 ? 'text-rose-200' : 'text-white'"
                      x-text="(sisaModalPeriod < 0 ? '-Rp ' : 'Rp ') + formatRupiah(sisaModalPeriod)">
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-white/10">
                <div class="bg-white/5 border border-white/10 rounded-xl p-3">
                    <p class="text-[10px] text-emerald-100/75 flex items-center gap-1 font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 7 7 17"/><path d="M17 17H7V7"/>
                        </svg>
                        <span>Modal Masuk</span>
                    </p>
                    <p class="text-xs sm:text-sm font-extrabold text-emerald-300 tabular-nums mt-1"
                       x-text="'Rp ' + formatRupiah(totalPeriodModal)">
                    </p>
                </div>

                <div class="bg-white/5 border border-white/10 rounded-xl p-3">
                    <p class="text-[10px] text-emerald-100/75 flex items-center gap-1 font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M7 17 17 7"/><path d="M7 7h10v10"/>
                        </svg>
                        <span>Pengeluaran</span>
                    </p>
                    <p class="text-xs sm:text-sm font-extrabold text-amber-300 tabular-nums mt-1"
                       x-text="'Rp ' + formatRupiah(totalPeriodPengeluaran)">
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Search Bar -->
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                x-model="search"
                placeholder="Cari kategori, kode transaksi, atau catatan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
            >
            <button
                type="button"
                x-show="search.length > 0"
                x-cloak
                @click="search = ''"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <!-- 5. Filter Periode (Per Hari & Per Bulan) -->
        <div class="flex items-center gap-1.5 overflow-x-auto md:flex-wrap md:overflow-visible no-scrollbar py-0.5">
            <button type="button" @click="dateFilter = 'all'; customDate = ''; customMonth = '';"
                :class="dateFilter === 'all' ? 'bg-[#173628] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-[11px] px-3 py-1.5 rounded-xl shrink-0 transition cursor-pointer">
                Semua Waktu
            </button>
            <button type="button" @click="dateFilter = 'today'; customDate = ''; customMonth = '';"
                :class="dateFilter === 'today' ? 'bg-[#173628] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-[11px] px-3 py-1.5 rounded-xl shrink-0 transition cursor-pointer">
                Hari Ini
            </button>
            <button type="button" @click="dateFilter = 'month'; customDate = ''; customMonth = '';"
                :class="dateFilter === 'month' ? 'bg-[#173628] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-[11px] px-3 py-1.5 rounded-xl shrink-0 transition cursor-pointer">
                Bulan Ini ({{ \Carbon\Carbon::now()->translatedFormat('M') }})
            </button>

            <!-- Pilih Bulan Tertentu -->
            <div class="relative shrink-0">
                <button type="button"
                    @click="$refs.monthPicker.showPicker ? $refs.monthPicker.showPicker() : $refs.monthPicker.click()"
                    :class="dateFilter === 'custom_month' ? 'bg-[#173628] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-[11px] px-2.5 py-1.5 rounded-xl transition cursor-pointer flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    <span x-text="dateFilter === 'custom_month' && customMonth ? formatCustomMonthLabel() : 'Per Bulan'"></span>
                </button>
                <input type="month" x-ref="monthPicker" x-model="customMonth"
                    @change="if (customMonth) { dateFilter = 'custom_month'; customDate = ''; }"
                    class="sr-only">
            </div>

            <!-- Pilih Hari / Tanggal Tertentu -->
            <div class="relative shrink-0">
                <button type="button"
                    @click="$refs.datePicker.showPicker ? $refs.datePicker.showPicker() : $refs.datePicker.click()"
                    :class="dateFilter === 'custom_date' ? 'bg-[#173628] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-[11px] px-2.5 py-1.5 rounded-xl transition cursor-pointer flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><path d="M8 14h.01M12 14h.01M16 14h.01"/>
                    </svg>
                    <span x-text="dateFilter === 'custom_date' && customDate ? formatCustomDateLabel() : 'Per Hari'"></span>
                </button>
                <input type="date" x-ref="datePicker" x-model="customDate"
                    @change="if (customDate) { dateFilter = 'custom_date'; customMonth = ''; }"
                    class="sr-only">
            </div>
        </div>

        <!-- 6. Filter Chips Jenis & Sort Button -->
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 flex-1">
                <button type="button" @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                    Semua
                </button>
                <button type="button" @click="filter = 'modal'"
                    :class="filter === 'modal' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                    Modal Masuk
                </button>
                <button type="button" @click="filter = 'pengeluaran'"
                    :class="filter === 'pengeluaran' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                    Pengeluaran
                </button>
                <button type="button" @click="filter = 'operasional'"
                    :class="filter === 'operasional' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                    Operasional
                </button>
            </div>

            <button type="button"
                    @click="sortDesc = !sortDesc"
                    :title="sortDesc ? 'Urutan: Terbaru' : 'Urutan: Terlama'"
                    class="bg-white border border-gray-200/80 hover:bg-gray-50 text-gray-600 p-2 rounded-xl shrink-0 transition cursor-pointer shadow-2xs">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 16 4 4 4-4"/><path d="M7 20V4"/><path d="m21 8-4-4-4 4"/><path d="M17 4v16"/>
                </svg>
            </button>
        </div>

        <!-- 7. Daftar Kartu Transaksi Keuangan -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <template x-for="entry in filteredEntries" :key="entry.uid">
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">

                    <!-- Baris 1: Kode & Tanggal -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-gray-900 tracking-tight" x-text="entry.code"></span>
                        <span class="text-[11px] font-medium text-gray-400" x-text="entry.date_short"></span>
                    </div>

                    <!-- Baris 2: Sumber + Kategori & Lihat Detail + Badge -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] text-gray-400 font-medium truncate" x-text="entry.source_account"></p>
                            <h3 class="text-sm font-bold text-gray-900 truncate mt-0.5" x-text="entry.category"></h3>
                        </div>

                        <div class="text-right shrink-0 space-y-1">
                            <a :href="entry.detail_url" class="block text-xs font-bold text-[#173628] hover:underline">
                                Lihat Detail
                            </a>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="entry.type === 'modal'
                                      ? 'bg-emerald-50 text-emerald-800 border border-emerald-100'
                                      : 'bg-rose-50 text-rose-600 border border-rose-100'"
                                  x-text="entry.type === 'modal' ? 'Modal Masuk' : 'Pengeluaran'">
                            </span>
                        </div>
                    </div>

                    <!-- Baris 3: Nominal & Catatan Singkat -->
                    <div class="pt-2.5 border-t border-gray-50 flex items-end justify-between gap-3">
                        <div class="shrink-0">
                            <span class="text-[10px] text-gray-400 block leading-tight">Nominal</span>
                            <span class="text-sm font-extrabold tabular-nums text-gray-900"
                                  x-text="(entry.type === 'modal' ? '+ Rp ' : '- Rp ') + formatRupiah(entry.amount)">
                            </span>
                        </div>

                        <p class="text-[11px] text-gray-400 truncate text-right max-w-[55%]"
                           x-text="entry.notes || '-'"></p>
                    </div>
                </div>
            </template>

            <!-- Empty State -->
            <div x-show="filteredEntries.length === 0" x-cloak class="md:col-span-2 xl:col-span-3 bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2">
                <p class="text-sm font-bold text-gray-700">Belum ada catatan</p>
                <p class="text-xs text-gray-400">Belum ada catatan modal atau pengeluaran yang sesuai filter ini.</p>
                <button type="button" @click="search = ''; filter = 'all'; dateFilter = 'all'; customDate = ''; customMonth = '';" class="mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                    Tampilkan Semua
                </button>
            </div>
        </div>

    </div>
</x-app-layout>
