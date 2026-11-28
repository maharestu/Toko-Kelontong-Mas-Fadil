<x-app-layout :title="'Riwayat Nota - '.config('app.name')" active="home">
    <div x-data="{
        search: '',
        filter: 'all',
        selectedSale: null,
        transactions: {{ Js::from($transactions) }},
        get filteredTransactions() {
            const q = this.search.toLowerCase().trim();
            return this.transactions.filter(t => {
                if (q) {
                    const hitNota = t.nota_code.toLowerCase().includes(q);
                    const hitCust = t.customer_display.toLowerCase().includes(q);
                    if (!hitNota && !hitCust) return false;
                }
                if (this.filter === 'today') return t.is_today;
                if (this.filter === 'direct') return !t.is_kasbon;
                if (this.filter === 'kasbon') return t.is_kasbon;
                return true;
            });
        },
        formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID').format(Number(amount) || 0);
        }
    }" class="p-4 sm:p-5 space-y-4">

        <!-- Header & Back Link -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 hover:text-black mb-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Home</span>
            </a>
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Riwayat Nota</h1>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar transaksi yang Anda layani</p>
                </div>
                <div class="text-right bg-emerald-50 border border-emerald-100 rounded-xl px-3 py-1.5 shrink-0">
                    <p class="text-[10px] text-emerald-700 font-semibold">Hari Ini ({{ $todayCount }} nota)</p>
                    <p class="text-xs font-extrabold text-[#173628] tabular-nums">Rp {{ number_format($todayTotal, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" x-model="search" placeholder="Cari no. nota atau nama pelanggan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-8 py-2.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
        </div>

        <!-- Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            <button type="button" @click="filter = 'all'"
                :class="filter === 'all' ? 'bg-[#173628] text-white font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Semua
            </button>
            <button type="button" @click="filter = 'today'"
                :class="filter === 'today' ? 'bg-[#173628] text-white font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Hari Ini
            </button>
            <button type="button" @click="filter = 'direct'"
                :class="filter === 'direct' ? 'bg-[#173628] text-white font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Tunai / Non-tunai
            </button>
            <button type="button" @click="filter = 'kasbon'"
                :class="filter === 'kasbon' ? 'bg-[#173628] text-white font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Kasbon
            </button>
        </div>

        <!-- Subheader -->
        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
            <span>DAFTAR NOTA &bull; <span class="text-gray-600" x-text="filteredTransactions.length"></span> TAMPIL</span>
            <span>URUTAN: TERBARU</span>
        </div>

        <!-- List Nota -->
        <div class="space-y-2.5">
            <template x-for="trx in filteredTransactions" :key="trx.id">
                <button type="button" @click="selectedSale = trx"
                    class="w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-center justify-between gap-3 text-left hover:border-gray-200 transition cursor-pointer">
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-bold text-gray-900 truncate" x-text="trx.customer_display"></p>
                        <p class="text-[11px] text-gray-400 mt-0.5" x-text="trx.nota_code + ' • ' + trx.time_label"></p>
                    </div>
                    <div class="text-right shrink-0 space-y-1">
                        <p class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(trx.total_amount)"></p>
                        <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold border"
                            :class="trx.badge_label === 'JATUH TEMPO'
                                ? 'bg-rose-50 text-rose-700 border-rose-100'
                                : (trx.badge_label === 'KASBON' ? 'bg-amber-50 text-amber-800 border-amber-200/70' : 'bg-emerald-50 text-emerald-700 border-emerald-100')"
                            x-text="trx.badge_label"></span>
                    </div>
                </button>
            </template>

            <div x-show="filteredTransactions.length === 0" x-cloak class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1">
                <p class="text-sm font-bold text-gray-700">Tidak ada nota ditemukan</p>
                <p class="text-xs text-gray-400">Belum ada transaksi yang sesuai pencarian atau filter ini.</p>
            </div>
        </div>

        <!-- Drawer Detail Nota -->
        @include('cashier.partials.sale-detail-drawer')
    </div>
</x-app-layout>
