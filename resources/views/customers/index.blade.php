<x-app-layout :title="'Customer - '.config('app.name')" active="customer">
    <div x-data="{
        search: @js($initialSearch),
        filter: 'all',
        sortBy: 'newest',
        customers: {{ Js::from($customers) }},
        showAddModal: {{ $openCreateModal ? 'true' : 'false' }},
        selectedCustomer: null,
        editingCustomer: null,
        deletingCustomer: null,

        get sortLabel() {
            if (this.sortBy === 'spent') return 'Belanja Terbanyak';
            if (this.sortBy === 'name') return 'Nama A-Z';
            return 'Terbaru';
        },

        cycleSort() {
            const order = ['newest', 'spent', 'name'];
            const idx = order.indexOf(this.sortBy);
            this.sortBy = order[(idx + 1) % order.length];
        },

        get filteredCustomers() {
            const q = this.search.toLowerCase().trim();
            const list = this.customers.filter(c => {
                if (q) {
                    const hitName = c.name.toLowerCase().includes(q);
                    const hitPhone = (c.phone && c.phone.toLowerCase().includes(q)) || (c.formatted_phone && c.formatted_phone.toLowerCase().includes(q));
                    if (!hitName && !hitPhone) return false;
                }
                if (this.filter === 'langganan') return c.is_langganan;
                if (this.filter === 'kasbon') return c.unpaid_kasbon > 0;
                if (this.filter === 'baru') return c.is_new;
                return true;
            });

            return [...list].sort((a, b) => {
                if (this.sortBy === 'spent') return b.total_spent - a.total_spent;
                if (this.sortBy === 'name') return a.name.localeCompare(b.name);
                return b.created_timestamp - a.created_timestamp || b.id - a.id;
            });
        },

        openEdit(customer) {
            this.selectedCustomer = null;
            this.editingCustomer = { ...customer };
        },

        openDelete(customer) {
            this.selectedCustomer = null;
            this.deletingCustomer = { ...customer };
        },

        formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID').format(Number(amount) || 0);
        }
    }" class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Customer -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Customer</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5">
                    {{ $totalCustomersCount }} pelanggan terdaftar
                </p>
            </div>
            <button
                type="button"
                @click="showAddModal = true"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.98] text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <line x1="19" x2="19" y1="8" y2="14"/>
                    <line x1="22" x2="16" y1="11" y2="11"/>
                </svg>
                <span>Tambah</span>
            </button>
        </div>

        <!-- 2. Search Bar -->
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                x-model="search"
                placeholder="Cari nama atau no. HP..."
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

        <!-- 3. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            <button type="button" @click="filter = 'all'"
                :class="filter === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Semua
            </button>
            <button type="button" @click="filter = 'langganan'"
                :class="filter === 'langganan' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Langganan
            </button>
            <button type="button" @click="filter = 'kasbon'"
                :class="filter === 'kasbon' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Punya Kasbon
            </button>
            <button type="button" @click="filter = 'baru'"
                :class="filter === 'baru' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer">
                Baru
            </button>
        </div>

        <!-- 4. Subheader Daftar & Sort -->
        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
            <span>DAFTAR CUSTOMER &bull; <span class="text-gray-600" x-text="filteredCustomers.length"></span> Tampil</span>
            <button type="button" @click="cycleSort()" class="normal-case font-semibold text-gray-500 hover:text-gray-900 cursor-pointer">
                Urutan: <span class="text-gray-700" x-text="sortLabel"></span>
            </button>
        </div>

        <!-- 5. Daftar Kartu Customer -->
        <div class="space-y-3">
            <template x-for="cust in filteredCustomers" :key="cust.id">
                <button type="button"
                    @click="selectedCustomer = cust"
                    class="w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] hover:border-gray-200 text-left space-y-3 transition cursor-pointer">

                    <!-- Baris Atas: Inisial, Nama, HP & Transaksi, Chevron -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#173628] border border-emerald-100 font-bold text-xs flex items-center justify-center shrink-0"
                                 x-text="cust.initials">
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-gray-900 truncate" x-text="cust.name"></h3>
                                <p class="text-[11px] text-gray-400 mt-0.5 truncate"
                                   x-text="cust.formatted_phone + ' • ' + cust.transactions_count + ' transaksi'">
                                </p>
                            </div>
                        </div>

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"/>
                        </svg>
                    </div>

                    <!-- Baris Bawah: Total Belanja & Badge Status Kasbon -->
                    <div class="pt-2.5 border-t border-gray-50 flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] text-gray-400 block leading-tight">Total Belanja</span>
                            <span class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums"
                                  x-text="'Rp ' + formatRupiah(cust.total_spent)"></span>
                        </div>

                        <template x-if="cust.kasbon_status === 'overdue'">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100 tabular-nums shrink-0"
                                  x-text="'JATUH TEMPO Rp ' + formatRupiah(cust.unpaid_kasbon)"></span>
                        </template>
                        <template x-if="cust.kasbon_status === 'unpaid'">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/70 tabular-nums shrink-0"
                                  x-text="'KASBON Rp ' + formatRupiah(cust.unpaid_kasbon)"></span>
                        </template>
                        <template x-if="cust.kasbon_status === 'none'">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0">
                                TANPA KASBON
                            </span>
                        </template>
                    </div>
                </button>
            </template>

            <!-- Empty State -->
            <div x-show="filteredCustomers.length === 0" x-cloak class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2">
                <p class="text-sm font-bold text-gray-700">Belum ada pelanggan yang cocok</p>
                <p class="text-xs text-gray-400">Tambah pelanggan baru atau ubah kata kunci pencarian.</p>
                <button type="button" @click="search = ''; filter = 'all';" class="mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Drawer Detail Customer -->
        <div x-show="selectedCustomer !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="selectedCustomer !== null" x-transition.opacity @click="selectedCustomer = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-emerald-50 text-[#173628] font-bold text-xs flex items-center justify-center shrink-0"
                             x-text="selectedCustomer ? selectedCustomer.initials : ''"></div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 truncate" x-text="selectedCustomer ? selectedCustomer.name : ''"></h3>
                            <p class="text-[11px] text-gray-400 truncate" x-text="selectedCustomer ? selectedCustomer.formatted_phone : ''"></p>
                        </div>
                    </div>
                    <button type="button" @click="selectedCustomer = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <template x-if="selectedCustomer">
                    <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                        <!-- Statistik Pelanggan -->
                        <div class="grid grid-cols-3 gap-2">
                            <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100">
                                <span class="text-[10px] text-gray-400 block">Transaksi</span>
                                <span class="text-xs font-extrabold text-gray-900" x-text="selectedCustomer.transactions_count + ' nota'"></span>
                            </div>
                            <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100">
                                <span class="text-[10px] text-gray-400 block">Total Belanja</span>
                                <span class="text-xs font-extrabold text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(selectedCustomer.total_spent)"></span>
                            </div>
                            <div class="rounded-2xl p-3 border"
                                 :class="selectedCustomer.unpaid_kasbon > 0 ? 'bg-amber-50 border-amber-200/70' : 'bg-emerald-50 border-emerald-100'">
                                <span class="text-[10px] text-gray-500 block">Sisa Kasbon</span>
                                <span class="text-xs font-extrabold tabular-nums"
                                      :class="selectedCustomer.unpaid_kasbon > 0 ? 'text-amber-900' : 'text-[#173628]'"
                                      x-text="'Rp ' + formatRupiah(selectedCustomer.unpaid_kasbon)"></span>
                            </div>
                        </div>

                        <!-- Alamat & Catatan -->
                        <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 space-y-1.5 text-xs">
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase block">Alamat</span>
                                <p class="text-gray-700" x-text="selectedCustomer.address || 'Belum ada alamat tercatat'"></p>
                            </div>
                            <div x-show="selectedCustomer.notes">
                                <span class="text-[10px] font-bold text-gray-400 uppercase block pt-1">Catatan</span>
                                <p class="text-gray-700" x-text="selectedCustomer.notes"></p>
                            </div>
                        </div>

                        <!-- Riwayat Transaksi Terakhir -->
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Transaksi Terakhir</span>
                            <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                                <template x-for="sale in selectedCustomer.recent_sales" :key="sale.id">
                                    <div class="p-3 flex items-center justify-between text-xs">
                                        <div>
                                            <p class="font-bold text-gray-900" x-text="sale.nota_code"></p>
                                            <p class="text-[10px] text-gray-400" x-text="sale.date_label"></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-bold text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(sale.total_amount)"></p>
                                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full"
                                                  :class="sale.badge_label === 'JATUH TEMPO' ? 'bg-rose-50 text-rose-700' : (sale.badge_label === 'KASBON' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700')"
                                                  x-text="sale.badge_label"></span>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="selectedCustomer.recent_sales.length === 0" class="p-3 text-center text-[11px] text-gray-400">
                                    Belum ada riwayat transaksi.
                                </div>
                            </div>
                        </div>

                        <!-- Aksi Cepat -->
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <a :href="'{{ route('cashier.index') }}?customer_id=' + selectedCustomer.id"
                               class="bg-[#173628] hover:bg-[#10271c] text-white text-xs font-bold py-3 rounded-xl text-center transition">
                                Transaksi Baru
                            </a>
                            <template x-if="selectedCustomer.unpaid_kasbon > 0">
                                <a :href="'{{ route('kasbon.index') }}?search=' + encodeURIComponent(selectedCustomer.name)"
                                   class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold py-3 rounded-xl text-center transition">
                                    Bayar Kasbon
                                </a>
                            </template>
                            <template x-if="selectedCustomer.unpaid_kasbon <= 0">
                                <button type="button" @click="openEdit(selectedCustomer)"
                                        class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold py-3 rounded-xl text-center transition cursor-pointer">
                                    Edit Data
                                </button>
                            </template>
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-gray-100">
                            <button type="button" @click="openEdit(selectedCustomer)" class="text-xs font-semibold text-gray-600 hover:text-gray-900 cursor-pointer">
                                Edit Profil Pelanggan
                            </button>
                            <button type="button" x-show="selectedCustomer.transactions_count === 0" @click="openDelete(selectedCustomer)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                                Hapus Pelanggan
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Drawer / Modal Tambah Customer -->
        <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="showAddModal" x-transition.opacity @click="showAddModal = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Tambah Customer Baru</h3>
                        <p class="text-[11px] text-gray-400">Simpan kontak pelanggan langganan &amp; kasbon</p>
                    </div>
                    <button type="button" @click="showAddModal = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <form action="{{ route('customers.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Nama Pelanggan *</label>
                        <input type="text" name="name" required placeholder="Contoh: Bu Siti / Warung Pak Budi"
                               class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="phone" maxlength="15" placeholder="Contoh: 081234567890"
                               class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Alamat</label>
                        <input type="text" name="address" placeholder="Contoh: Jl. Melati No. 12"
                               class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Batas limit kasbon atau preferensi pelanggan..."
                                  class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none resize-none"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-[#173628] hover:bg-[#10271c] text-white font-bold text-sm py-3 rounded-xl shadow-xs transition cursor-pointer">
                        Simpan Customer
                    </button>
                </form>
            </div>
        </div>

        <!-- Drawer Edit Customer -->
        <div x-show="editingCustomer !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="editingCustomer !== null" x-transition.opacity @click="editingCustomer = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Edit Data Customer</h3>
                    <button type="button" @click="editingCustomer = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <template x-if="editingCustomer">
                    <form :action="'/customers/' + editingCustomer.id" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Nama Pelanggan *</label>
                            <input type="text" name="name" x-model="editingCustomer.name" required
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">No. HP / WhatsApp</label>
                            <input type="text" name="phone" x-model="editingCustomer.phone" maxlength="15"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Alamat</label>
                            <input type="text" name="address" x-model="editingCustomer.address"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Catatan</label>
                            <textarea name="notes" rows="2" x-model="editingCustomer.notes"
                                      class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none resize-none"></textarea>
                        </div>
                        <button type="submit" class="w-full bg-[#173628] hover:bg-[#10271c] text-white font-bold text-sm py-3 rounded-xl shadow-xs transition cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </form>
                </template>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Customer -->
        <div x-show="deletingCustomer !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="deletingCustomer = null" class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-gray-100 space-y-4">
                <h3 class="text-lg font-bold text-gray-900">Hapus Customer?</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Hapus <span class="font-bold text-gray-900" x-text="deletingCustomer ? deletingCustomer.name : ''"></span> dari daftar pelanggan?
                </p>
                <template x-if="deletingCustomer">
                    <form :action="'/customers/' + deletingCustomer.id" method="POST" class="flex items-center gap-2.5">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="deletingCustomer = null" class="flex-1 py-2.5 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 rounded-xl text-xs font-semibold text-white cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </template>
            </div>
        </div>

    </div>
</x-app-layout>
