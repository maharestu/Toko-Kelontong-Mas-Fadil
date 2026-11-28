<x-app-layout :title="'Kasbon - '.config('app.name')" active="kasbon">
    <div x-data="{
        search: @js($initialSearch),
        filter: @js($initialFilter),
        entries: {{ Js::from($entries) }},
        activePaymentEntry: null,
        selectedSaleIds: [],
        paymentAmount: 0,
        paymentOption: 'lunas',
        paymentMethod: 'cash',
        paymentNotes: '',
        paymentPaidAt: '',
        activeHistoryEntry: null,
        showRecordModal: false,
        recordCustomerType: 'registered',
        recordCustomerId: '',
        recordCustomerName: '',
        recordDueDate: '',
        recordRecordedAt: '',

        init() {
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            const localIso = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
            this.recordRecordedAt = localIso;
            this.paymentPaidAt = localIso;

            const d = new Date();
            d.setDate(d.getDate() + 7);
            this.recordDueDate = d.toISOString().slice(0, 10);
        },

        get filteredEntries() {
            const q = this.search.toLowerCase().trim();
            return this.entries.filter(e => {
                if (q && !e.customer_name.toLowerCase().includes(q)) return false;
                if (this.filter === 'unpaid') return e.status === 'unpaid' || e.status === 'overdue';
                if (this.filter === 'overdue') return e.status === 'overdue';
                if (this.filter === 'paid') return e.status === 'paid';
                return true;
            });
        },

        get selectedNotesTotal() {
            if (!this.activePaymentEntry) return 0;
            return this.activePaymentEntry.notes
                .filter(n => this.selectedSaleIds.includes(String(n.id)) || this.selectedSaleIds.includes(n.id))
                .reduce((sum, n) => sum + Number(n.remaining_debt || 0), 0);
        },

        openPaymentModal(entry) {
            this.activePaymentEntry = entry;
            this.selectedSaleIds = entry.sale_ids.map(id => Number(id));
            this.paymentOption = 'lunas';
            this.paymentAmount = Math.round(entry.remaining_debt);
            this.paymentMethod = 'cash';
            this.paymentNotes = '';
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            this.paymentPaidAt = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
        },

        selectPaymentOption(opt) {
            this.paymentOption = opt;
            if (opt === 'lunas') {
                this.paymentAmount = Math.round(this.selectedNotesTotal);
            } else {
                if (this.paymentAmount >= this.selectedNotesTotal) {
                    this.paymentAmount = '';
                }
                this.$nextTick(() => {
                    this.$refs.amountInput?.focus();
                });
            }
        },

        onAmountInput() {
            if (Number(this.paymentAmount) >= Number(this.selectedNotesTotal)) {
                this.paymentOption = 'lunas';
            } else if (Number(this.paymentAmount) > 0) {
                this.paymentOption = 'cicil';
            }
        },

        toggleSaleSelection(saleId) {
            const numId = Number(saleId);
            const idx = this.selectedSaleIds.indexOf(numId);
            if (idx >= 0) {
                if (this.selectedSaleIds.length > 1) {
                    this.selectedSaleIds.splice(idx, 1);
                }
            } else {
                this.selectedSaleIds.push(numId);
            }
            if (this.paymentOption === 'lunas') {
                this.paymentAmount = Math.round(this.selectedNotesTotal);
            } else if (this.paymentAmount > this.selectedNotesTotal) {
                this.paymentAmount = Math.round(this.selectedNotesTotal);
            }
        },

        setRecordDueDays(days) {
            const d = new Date();
            d.setDate(d.getDate() + days);
            this.recordDueDate = d.toISOString().slice(0, 10);
        },

        formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID').format(Number(amount) || 0);
        }
    }" class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Kasbon -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Kasbon</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5">Catatan utang pelanggan</p>
            </div>
            <button
                type="button"
                @click="showRecordModal = true"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.98] text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Catat</span>
            </button>
        </div>

        <!-- 2. Hero Summary Card (Dark Green Project Signature) -->
        <div class="bg-[#173628] text-white rounded-2xl p-4 sm:p-5 shadow-[0_2px_10px_rgba(18,59,40,0.18)] space-y-3">
            <span class="text-[10px] font-bold text-emerald-200/80 uppercase tracking-wider block">
                TOTAL KASBON BELUM LUNAS
            </span>

            <div class="flex items-baseline gap-1.5">
                <span class="text-sm font-semibold text-emerald-200/80">Rp</span>
                <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ number_format($totalUnpaidKasbon, 0, ',', '.') }}
                </span>
            </div>

            <div class="flex items-center gap-2 flex-wrap pt-0.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-white border border-white/15">
                    {{ $unpaidCustomersCount }} pelanggan
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold {{ $overdueCustomersCount > 0 ? 'bg-amber-200 text-amber-950' : 'bg-white/10 text-emerald-100 border border-white/15' }}">
                    {{ $overdueCustomersCount }} jatuh tempo
                </span>
            </div>
        </div>

        <!-- 3. Search Bar -->
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                x-model="search"
                placeholder="Cari nama pelanggan..."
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

        <!-- 4. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            <button type="button" @click="filter = 'all'"
                :class="filter === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Semua
            </button>
            <button type="button" @click="filter = 'unpaid'"
                :class="filter === 'unpaid' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Belum Lunas
            </button>
            <button type="button" @click="filter = 'overdue'"
                :class="filter === 'overdue' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Jatuh Tempo
            </button>
            <button type="button" @click="filter = 'paid'"
                :class="filter === 'paid' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Lunas
            </button>
        </div>

        <!-- 5. Subheader -->
        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
            <span>DAFTAR KASBON &bull; <span class="text-gray-600" x-text="filteredEntries.length"></span> Tampil</span>
            <span class="normal-case font-semibold text-gray-500">Urutan: Jatuh Tempo</span>
        </div>

        <!-- 6. Daftar Kartu Kasbon -->
        <div class="space-y-3">
            <template x-for="entry in filteredEntries" :key="entry.group_key">
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">

                    <!-- Baris Atas: Inisial, Nama & Nota, Sisa Utang -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full font-bold text-xs flex items-center justify-center shrink-0 border"
                                 :class="entry.status === 'overdue'
                                     ? 'bg-rose-50 text-rose-700 border-rose-100'
                                     : (entry.status === 'paid' ? 'bg-emerald-50 text-[#173628] border-emerald-100' : 'bg-amber-50 text-amber-800 border-amber-100')"
                                 x-text="entry.initials">
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-gray-900 truncate" x-text="entry.customer_name"></h3>
                                <p class="text-[11px] text-gray-400 mt-0.5 truncate"
                                   x-text="entry.status === 'paid' ? entry.since_label : (entry.since_label + ' • ' + entry.notes_count + ' nota')">
                                </p>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="text-[10px] text-gray-400 block leading-tight"
                                  x-text="entry.status === 'paid' ? 'Total Lunas' : 'Sisa Utang'"></span>
                            <span class="text-sm font-extrabold tabular-nums"
                                  :class="entry.status === 'overdue'
                                      ? 'text-rose-700'
                                      : (entry.status === 'paid' ? 'text-emerald-700' : 'text-gray-900')"
                                  x-text="'Rp ' + formatRupiah(entry.status === 'paid' ? entry.total_original : entry.remaining_debt)">
                            </span>
                        </div>
                    </div>

                    <!-- Baris Bawah: Status Tempo & Tombol Aksi -->
                    <div class="pt-2.5 border-t border-gray-50 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0 text-[11px] font-medium"
                             :class="entry.status === 'overdue'
                                 ? 'text-rose-700 font-semibold'
                                 : (entry.status === 'paid' ? 'text-emerald-700' : 'text-gray-600')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span class="truncate" x-text="entry.due_label"></span>
                        </div>

                        <template x-if="entry.status !== 'paid'">
                            <button
                                type="button"
                                @click="openPaymentModal(entry)"
                                class="bg-[#173628] hover:bg-[#10271c] active:scale-95 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0 shadow-2xs"
                            >
                                Catat Pembayaran
                            </button>
                        </template>

                        <template x-if="entry.status === 'paid'">
                            <button
                                type="button"
                                @click="activeHistoryEntry = entry"
                                class="bg-emerald-50 hover:bg-emerald-100 text-[#173628] border border-emerald-200/70 text-xs font-semibold px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0"
                            >
                                Riwayat Lunas
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Empty State -->
            <div x-show="filteredEntries.length === 0" x-cloak class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2">
                <p class="text-sm font-bold text-gray-700">Tidak ada data kasbon</p>
                <p class="text-xs text-gray-400">Belum ada catatan kasbon yang cocok dengan filter ini.</p>
                <button type="button" @click="search = ''; filter = 'all';" class="mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                    Tampilkan Semua
                </button>
            </div>
        </div>

        <!-- Drawer Catat Pembayaran Kasbon -->
        <div x-show="activePaymentEntry !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="activePaymentEntry !== null" x-transition.opacity @click="activePaymentEntry = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Catat Pembayaran Kasbon</h3>
                        <p class="text-[11px] text-gray-400" x-text="activePaymentEntry ? activePaymentEntry.customer_name : ''"></p>
                    </div>
                    <button type="button" @click="activePaymentEntry = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <template x-if="activePaymentEntry">
                    <form action="{{ route('kasbon.payments.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-4">
                        @csrf
                        <template x-for="sid in selectedSaleIds" :key="sid">
                            <input type="hidden" name="sale_ids[]" :value="sid">
                        </template>

                        <!-- Total Sisa Utang Banner -->
                        <div class="bg-[#173628] text-white rounded-2xl p-4 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-bold text-emerald-200/80 uppercase block">Total Sisa Utang Dipilih</span>
                                <span class="text-xl font-black tabular-nums" x-text="'Rp ' + formatRupiah(selectedNotesTotal)"></span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10"
                                  x-text="selectedSaleIds.length + ' nota'"></span>
                        </div>

                        <!-- Pilih Nota Belum Lunas -->
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">NOTA BELUM LUNAS</span>
                            <div class="bg-gray-50 border border-gray-100 rounded-2xl divide-y divide-gray-100 max-h-40 overflow-y-auto">
                                <template x-for="note in activePaymentEntry.notes" :key="note.id">
                                    <label class="p-3 flex items-center justify-between gap-2 cursor-pointer hover:bg-white transition">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <input type="checkbox"
                                                   :checked="selectedSaleIds.includes(Number(note.id))"
                                                   @change="toggleSaleSelection(note.id)"
                                                   class="w-4 h-4 rounded text-[#173628] focus:ring-[#173628]">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-900" x-text="note.nota_code + ' • ' + note.date_label"></p>
                                                <p class="text-[10px] text-gray-400 truncate" x-text="note.items_summary"></p>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="text-xs font-extrabold tabular-nums"
                                                  :class="note.is_overdue ? 'text-rose-700' : 'text-gray-900'"
                                                  x-text="'Rp ' + formatRupiah(note.remaining_debt)"></span>
                                            <span class="block text-[9px]"
                                                  :class="note.is_overdue ? 'text-rose-600 font-semibold' : 'text-gray-400'"
                                                  x-text="note.due_label"></span>
                                        </div>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <!-- Nominal Bayar -->
                        <div class="space-y-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">NOMINAL PEMBAYARAN (RP)</label>

                            <!-- Pilihan Bayar Lunas & Cicil -->
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="selectPaymentOption('lunas')"
                                        :class="paymentOption === 'lunas'
                                            ? 'bg-emerald-50 text-[#173628] border-emerald-300 font-bold shadow-xs'
                                            : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 font-medium'"
                                        class="text-xs px-4 py-2 rounded-xl border transition cursor-pointer">
                                    Bayar Lunas
                                </button>
                                <button type="button"
                                        @click="selectPaymentOption('cicil')"
                                        :class="paymentOption === 'cicil'
                                            ? 'bg-emerald-50 text-[#173628] border-emerald-300 font-bold shadow-xs'
                                            : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 font-medium'"
                                        class="text-xs px-4 py-2 rounded-xl border transition cursor-pointer">
                                    Cicil
                                </button>
                            </div>

                            <input type="number"
                                   name="amount"
                                   x-ref="amountInput"
                                   x-model.number="paymentAmount"
                                   @input="onAmountInput()"
                                   min="1"
                                   :max="selectedNotesTotal"
                                   required
                                   :placeholder="paymentOption === 'cicil' ? 'Ketik nominal cicilan...' : 'Nominal pelunasan'"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-base font-black text-gray-900 outline-none tabular-nums">

                            <div x-show="paymentOption === 'cicil' && paymentAmount > 0 && paymentAmount < selectedNotesTotal" class="text-[11px] text-gray-500 font-medium px-0.5">
                                Sisa utang setelah dicicil: <strong class="text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(Math.max(0, selectedNotesTotal - paymentAmount))"></strong>
                            </div>
                        </div>

                        <!-- Metode Pembayaran -->
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">METODE PEMBAYARAN</span>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">
                                    <div :class="paymentMethod === 'cash' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'"
                                         class="py-2 rounded-xl text-center text-xs font-bold transition">Tunai</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="sr-only">
                                    <div :class="paymentMethod === 'qris' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'"
                                         class="py-2 rounded-xl text-center text-xs font-bold transition">QRIS</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="sr-only">
                                    <div :class="paymentMethod === 'transfer' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'"
                                         class="py-2 rounded-xl text-center text-xs font-bold transition">Transfer</div>
                                </label>
                            </div>
                        </div>

                        <!-- Waktu Pembayaran -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Waktu Pembayaran</label>
                                <span class="text-[10px] text-emerald-700 font-semibold">WIB</span>
                            </div>
                            <input type="datetime-local" name="paid_at" x-model="paymentPaidAt"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none">
                        </div>

                        <!-- Catatan -->
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                            <input type="text" name="notes" x-model="paymentNotes" placeholder="Contoh: Cicilan ke-2 atau pelunasan..."
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none">
                        </div>

                        <!-- Riwayat Cicilan Terakhir -->
                        <div x-show="activePaymentEntry.payments_history.length > 0" class="space-y-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Riwayat Cicilan Sebelumnya</span>
                            <div class="bg-gray-50 border border-gray-100 rounded-2xl divide-y divide-gray-100">
                                <template x-for="(pm, idx) in activePaymentEntry.payments_history" :key="idx">
                                    <div class="p-2.5 flex items-center justify-between text-[11px]">
                                        <div>
                                            <p class="font-semibold text-gray-800" x-text="pm.method + ' • ' + pm.paid_at"></p>
                                            <p class="text-[10px] text-gray-400" x-text="pm.notes || 'Pembayaran kasbon'"></p>
                                        </div>
                                        <span class="font-bold text-emerald-700 tabular-nums" x-text="'Rp ' + formatRupiah(pm.amount)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <button type="submit"
                                :disabled="!paymentAmount || paymentAmount <= 0 || paymentAmount > selectedNotesTotal"
                                class="w-full bg-[#173628] hover:bg-[#10271c] disabled:opacity-50 text-white font-bold text-sm py-3.5 rounded-2xl shadow-md transition cursor-pointer">
                            <span x-text="paymentOption === 'lunas' || paymentAmount >= selectedNotesTotal ? 'Simpan Pelunasan Kasbon' : 'Simpan Pembayaran Cicil'"></span>
                        </button>
                    </form>
                </template>
            </div>
        </div>

        <!-- Drawer Riwayat Lunas -->
        <div x-show="activeHistoryEntry !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="activeHistoryEntry !== null" x-transition.opacity @click="activeHistoryEntry = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>
            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[80vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900" x-text="activeHistoryEntry ? activeHistoryEntry.customer_name : ''"></h3>
                        <p class="text-[11px] text-emerald-700 font-semibold" x-text="activeHistoryEntry ? activeHistoryEntry.due_label : ''"></p>
                    </div>
                    <button type="button" @click="activeHistoryEntry = null" class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>
                <template x-if="activeHistoryEntry">
                    <div class="p-4 overflow-y-auto no-scrollbar space-y-3">
                        <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-3.5 flex items-center justify-between">
                            <span class="text-xs font-semibold text-emerald-800">Total Dilunasi</span>
                            <span class="text-base font-extrabold text-[#173628] tabular-nums" x-text="'Rp ' + formatRupiah(activeHistoryEntry.total_original)"></span>
                        </div>
                        <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                            <template x-for="(pm, idx) in activeHistoryEntry.payments_history" :key="idx">
                                <div class="p-3 flex items-center justify-between text-xs">
                                    <div>
                                        <p class="font-bold text-gray-900" x-text="pm.method"></p>
                                        <p class="text-[10px] text-gray-400" x-text="pm.paid_at"></p>
                                    </div>
                                    <span class="font-bold text-emerald-700 tabular-nums" x-text="'Rp ' + formatRupiah(pm.amount)"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Drawer + Catat Kasbon Baru -->
        <div x-show="showRecordModal" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="showRecordModal" x-transition.opacity @click="showRecordModal = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Catat Kasbon Baru</h3>
                        <p class="text-[11px] text-gray-400">Buat catatan utang baru atau belanja lewat kasir</p>
                    </div>
                    <button type="button" @click="showRecordModal = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    <a href="{{ route('cashier.index', ['payment' => 'kredit']) }}"
                       class="w-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/70 rounded-2xl p-3.5 flex items-center justify-between gap-2 transition">
                        <div>
                            <p class="text-xs font-bold text-[#173628]">Pilih Barang dari Katalog Kasir</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5">Otomatis potong stok &amp; catat sebagai kasbon</p>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                        </svg>
                    </a>

                    <form action="{{ route('kasbon.store') }}" method="POST" class="space-y-3.5 border-t border-gray-100 pt-3">
                        @csrf
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">ATAU CATAT NOMINAL LANGSUNG</span>

                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="customer_type" value="registered" x-model="recordCustomerType" class="sr-only">
                                <div :class="recordCustomerType === 'registered' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'"
                                     class="py-2 rounded-xl text-center text-xs font-bold transition">Pelanggan Terdaftar</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="customer_type" value="umum" x-model="recordCustomerType" class="sr-only">
                                <div :class="recordCustomerType === 'umum' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'"
                                     class="py-2 rounded-xl text-center text-xs font-bold transition">Nama Baru / Umum</div>
                            </label>
                        </div>

                        <div x-show="recordCustomerType === 'registered'">
                            <select name="customer_id" x-model="recordCustomerId"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                                <option value="">-- Pilih Pelanggan --</option>
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->phone ? ' ('.$cust->phone.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="recordCustomerType === 'umum'" x-cloak>
                            <input type="text" name="customer_name" x-model="recordCustomerName" placeholder="Nama pelanggan..."
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Nominal Utang (Rp) *</label>
                            <input type="number" name="amount" min="100" required placeholder="Contoh: 50000"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-sm font-bold text-gray-900 outline-none tabular-nums">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Waktu Transaksi Kasbon</label>
                                <span class="text-[10px] text-emerald-700 font-semibold">WIB</span>
                            </div>
                            <input type="datetime-local" name="recorded_at" x-model="recordRecordedAt"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Jatuh Tempo (Opsional)</label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="setRecordDueDays(7)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">7 Hari</button>
                                <button type="button" @click="setRecordDueDays(14)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">14 Hari</button>
                                <button type="button" @click="setRecordDueDays(30)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">30 Hari</button>
                            </div>
                            <input type="date" name="due_date" x-model="recordDueDate"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <button type="submit" class="w-full bg-[#173628] hover:bg-[#10271c] text-white font-bold text-sm py-3 rounded-xl shadow-xs transition cursor-pointer">
                            Simpan Catatan Kasbon
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
