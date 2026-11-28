<x-app-layout :title="'Keranjang - '.config('app.name')" active="keranjang">
    @php
        $cartStorageKey = 'tma_kasir_cart_'.(Auth::id() ?? 0);
        $productsPayload = $products->map(fn ($p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'initials' => \App\Models\Customer::makeInitials($p->name),
            'unit' => $p->unit ?? 'pcs',
            'stock' => (int) $p->stock,
            'price' => (float) $p->current_selling_price,
            'image_url' => $p->image_url,
        ])->values();
    @endphp

    <div x-data="{
        storageKey: @js($cartStorageKey),
        cart: {},
        products: {{ Js::from($productsPayload) }},
        customers: {{ Js::from($customers) }},
        customerType: 'umum',
        customerId: '',
        customerName: '',
        orderType: 'direct',
        deliveryAddress: '',
        paymentMode: 'tunai',
        nonTunaiMethod: 'qris',
        paidAmount: 0,
        dueDate: '',
        quickCashNominals: [20000, 50000, 100000, 150000, 200000],
        showCustomerModal: false,
        customerSearch: '',
        showPaymentDrawer: false,
        showReceiptModal: {{ session('sale_receipt') ? 'true' : 'false' }},
        showQuickAddCustomer: false,
        newCustName: '',
        newCustPhone: '',
        newCustAddress: '',
        quickAddError: '',
        isSavingCustomer: false,

        init() {
            const shouldClearCart = {{ session('sale_receipt') ? 'true' : 'false' }};
            let state = this.readStorage();

            if (shouldClearCart) {
                state = this.defaultState();
                this.writeStorage(state);
            }

            const validItems = {};
            Object.entries(state.items || {}).forEach(([id, rawQty]) => {
                const product = this.products.find(p => String(p.id) === String(id));
                const qty = parseInt(rawQty, 10) || 0;
                if (product && product.stock > 0 && qty > 0) {
                    validItems[product.id] = Math.min(qty, product.stock);
                }
            });

            this.cart = validItems;
            this.customerType = state.customerType || 'umum';
            this.customerId = state.customerId ? String(state.customerId) : '';
            this.customerName = state.customerName || '';
            this.orderType = state.orderType || 'direct';
            this.deliveryAddress = state.deliveryAddress || '';
            this.paymentMode = state.paymentMode || 'tunai';
            this.nonTunaiMethod = state.nonTunaiMethod || 'qris';
            this.dueDate = state.dueDate || this.defaultDueDate(7);
            this.paidAmount = this.totalCartPrice;

            this.persist();
        },

        defaultState() {
            return {
                items: {},
                customerType: 'umum',
                customerId: '',
                customerName: '',
                orderType: 'direct',
                deliveryAddress: '',
                paymentMode: 'tunai',
                nonTunaiMethod: 'qris',
                dueDate: this.defaultDueDate(7)
            };
        },

        defaultDueDate(days) {
            const d = new Date();
            d.setDate(d.getDate() + days);
            return d.toISOString().slice(0, 10);
        },

        readStorage() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                if (!raw) return this.defaultState();
                return { ...this.defaultState(), ...JSON.parse(raw) };
            } catch (e) {
                return this.defaultState();
            }
        },

        writeStorage(state) {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(state));
            } catch (e) {}
        },

        persist() {
            this.writeStorage({
                items: { ...this.cart },
                customerType: this.customerType,
                customerId: this.customerId,
                customerName: this.customerName,
                orderType: this.orderType,
                deliveryAddress: this.deliveryAddress,
                paymentMode: this.paymentMode,
                nonTunaiMethod: this.nonTunaiMethod,
                dueDate: this.dueDate
            });
            window.dispatchEvent(new CustomEvent('kasir-cart-updated', {
                detail: { count: this.totalItemCount }
            }));
        },

        get cartItems() {
            return Object.keys(this.cart)
                .map(id => {
                    const product = this.products.find(p => p.id == id);
                    const qty = this.cart[id] || 0;
                    if (!product || qty <= 0) return null;
                    return {
                        ...product,
                        qty: qty,
                        subtotal: qty * product.price
                    };
                })
                .filter(item => item !== null);
        },

        get totalItemCount() {
            return Object.values(this.cart).reduce((sum, qty) => sum + (parseInt(qty, 10) || 0), 0);
        },

        get totalUniqueCount() {
            return this.cartItems.length;
        },

        get totalCartPrice() {
            return this.cartItems.reduce((sum, item) => sum + item.subtotal, 0);
        },

        get selectedCustomer() {
            if (this.customerType !== 'registered' || !this.customerId) return null;
            return this.customers.find(c => String(c.id) === String(this.customerId)) || null;
        },

        get customerDisplayTitle() {
            if (this.selectedCustomer) return this.selectedCustomer.name;
            if (this.customerName && this.customerName.trim() !== '') return this.customerName.trim();
            return 'Pelanggan Umum';
        },

        get customerDisplayInitials() {
            if (this.selectedCustomer) return this.selectedCustomer.initials;
            if (this.customerName && this.customerName.trim() !== '') {
                const parts = this.customerName.trim().split(/\s+/);
                return parts.length > 1
                    ? (parts[0][0] + parts[1][0]).toUpperCase()
                    : parts[0].slice(0, 2).toUpperCase();
            }
            return 'UM';
        },

        get customerDisplaySubtitle() {
            if (this.selectedCustomer) {
                const seg = this.selectedCustomer.is_langganan ? 'Langganan' : 'Terdaftar';
                if (this.selectedCustomer.unpaid_kasbon > 0) {
                    return seg + ' • Kasbon Rp ' + this.formatRupiah(this.selectedCustomer.unpaid_kasbon);
                }
                return seg + ' • Tanpa kasbon';
            }
            return this.orderType === 'delivery' ? 'Walk-in • Antar / Titip' : 'Walk-in • Langsung di Toko';
        },

        get filteredCustomers() {
            const q = this.customerSearch.toLowerCase().trim();
            if (!q) return this.customers;
            return this.customers.filter(c =>
                c.name.toLowerCase().includes(q) || (c.phone && c.phone.toLowerCase().includes(q))
            );
        },

        get calculatedChange() {
            if (this.paymentMode === 'kasbon') return 0;
            const paid = parseFloat(this.paidAmount) || 0;
            return Math.max(0, paid - this.totalCartPrice);
        },

        get backendPaymentType() {
            return this.paymentMode === 'kasbon' ? 'kredit' : 'langsung';
        },

        get backendPaymentMethod() {
            if (this.paymentMode === 'tunai') return 'cash';
            if (this.paymentMode === 'nontunai') return this.nonTunaiMethod;
            return 'cash';
        },

        increaseQty(item) {
            const currentQty = this.cart[item.id] || 0;
            if (currentQty < item.stock) {
                this.cart[item.id] = currentQty + 1;
                this.paidAmount = this.totalCartPrice;
                this.persist();
            }
        },

        decreaseQty(item) {
            const currentQty = this.cart[item.id] || 0;
            if (currentQty > 1) {
                this.cart[item.id] = currentQty - 1;
            } else {
                delete this.cart[item.id];
            }
            this.paidAmount = this.totalCartPrice;
            this.persist();
        },

        clearCart() {
            this.cart = {};
            this.paidAmount = 0;
            this.persist();
        },

        selectWalkIn() {
            this.customerType = 'umum';
            this.customerId = '';
            this.persist();
        },

        selectRegisteredCustomer(c) {
            this.customerType = 'registered';
            this.customerId = String(c.id);
            this.customerName = c.name;
            if (!this.deliveryAddress && c.address) {
                this.deliveryAddress = c.address;
            }
            this.persist();
            this.showCustomerModal = false;
        },

        setPaymentMode(mode) {
            this.paymentMode = mode;
            if (mode === 'tunai') {
                this.paidAmount = this.totalCartPrice;
            }
            this.persist();
        },

        openPaymentDrawer() {
            if (this.totalItemCount === 0) return;
            this.paidAmount = this.totalCartPrice;
            if (!this.dueDate) {
                this.dueDate = this.defaultDueDate(7);
            }
            this.showPaymentDrawer = true;
        },

        async saveQuickCustomer() {
            this.quickAddError = '';
            if (!this.newCustName.trim()) {
                this.quickAddError = 'Nama pelanggan wajib diisi.';
                return;
            }
            this.isSavingCustomer = true;
            try {
                const res = await fetch('{{ route('customers.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content
                    },
                    body: JSON.stringify({
                        name: this.newCustName.trim(),
                        phone: this.newCustPhone.trim(),
                        address: this.newCustAddress.trim()
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    this.quickAddError = data.message || 'Gagal menyimpan pelanggan.';
                } else if (data.customer) {
                    this.customers.unshift(data.customer);
                    this.selectRegisteredCustomer(data.customer);
                    this.newCustName = '';
                    this.newCustPhone = '';
                    this.newCustAddress = '';
                    this.showQuickAddCustomer = false;
                }
            } catch (err) {
                this.quickAddError = 'Terjadi gangguan jaringan.';
            } finally {
                this.isSavingCustomer = false;
            }
        },

        formatRupiah(number) {
            return new Intl.NumberFormat('id-ID').format(Number(number) || 0);
        }
    }" class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Keranjang -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Keranjang</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5">
                    Nota {{ $nextNotaCode }} &bull; <span x-text="totalItemCount + ' Item'"></span>
                </p>
            </div>

            <button
                type="button"
                x-show="totalItemCount > 0"
                x-cloak
                @click="clearCart()"
                class="bg-rose-50 hover:bg-rose-100 active:scale-95 text-rose-700 border border-rose-200/70 text-xs font-semibold px-3 py-2 rounded-xl inline-flex items-center gap-1.5 transition cursor-pointer shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18"/>
                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                </svg>
                <span>Kosongkan</span>
            </button>
        </div>

        <!-- Empty State saat Keranjang Kosong -->
        <div x-show="totalItemCount === 0" x-cloak class="bg-white rounded-2xl p-8 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-3 my-4">
            <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="8" cy="21" r="1"/>
                    <circle cx="19" cy="21" r="1"/>
                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900">Keranjang Masih Kosong</h2>
                <p class="text-xs text-gray-400 mt-1">Pilih produk di katalog kasir untuk mulai mencatat transaksi.</p>
            </div>
            <a href="{{ route('cashier.index') }}"
                class="inline-flex items-center justify-center gap-2 bg-[#173628] hover:bg-[#10271c] text-white text-xs font-bold px-5 py-3 rounded-xl shadow-xs transition">
                <span>Buka Katalog Kasir</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- Konten Keranjang (Jika Ada Item) -->
        <div x-show="totalItemCount > 0" x-cloak class="space-y-4">

            <!-- 2. Card PELANGGAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN</span>
                    <span x-show="orderType === 'delivery'" x-cloak class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        ANTAR / TITIP
                    </span>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#173628] border border-emerald-100 font-bold text-xs flex items-center justify-center shrink-0"
                             x-text="customerDisplayInitials">
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate" x-text="customerDisplayTitle"></p>
                            <p class="text-[11px] text-gray-500 truncate" x-text="customerDisplaySubtitle"></p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="showCustomerModal = true"
                        class="bg-gray-100 hover:bg-gray-200 active:scale-95 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-xl transition cursor-pointer shrink-0"
                    >
                        Ganti
                    </button>
                </div>
            </div>

            <!-- 3. Section DAFTAR PESANAN -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-0.5">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        DAFTAR PESANAN (<span x-text="totalUniqueCount"></span> JENIS PRODUK)
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                        STOK TERVERIFIKASI
                    </span>
                </div>

                <!-- Item Cards -->
                <div class="space-y-2.5">
                    <template x-for="item in cartItems" :key="item.id">
                        <div class="bg-white rounded-2xl p-3.5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-start gap-3">
                            <!-- Thumbnail atau Inisial -->
                            <div class="w-12 h-12 rounded-xl bg-gray-100 border border-gray-100 flex items-center justify-center overflow-hidden shrink-0 text-gray-600 font-bold text-xs">
                                <template x-if="item.image_url">
                                    <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!item.image_url">
                                    <span x-text="item.initials"></span>
                                </template>
                            </div>

                            <!-- Info + Stepper + Subtotal -->
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-xs sm:text-sm font-bold text-gray-900 leading-snug truncate" x-text="item.name"></h3>
                                        <p class="text-[11px] text-gray-400 mt-0.5 tabular-nums">
                                            @ <span x-text="'Rp ' + formatRupiah(item.price)"></span> / <span x-text="item.unit"></span>
                                            &bull; Maks. <span x-text="item.stock + ' ' + item.unit"></span>
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[10px] text-gray-400 block leading-tight">Subtotal</span>
                                        <span class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(item.subtotal)"></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="inline-flex items-center gap-1.5 bg-gray-50 p-0.5 rounded-xl border border-gray-100">
                                        <button
                                            type="button"
                                            @click="decreaseQty(item)"
                                            class="w-7 h-7 rounded-lg bg-white hover:bg-gray-200 active:scale-90 text-gray-700 flex items-center justify-center font-bold text-xs shadow-xs transition cursor-pointer"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                            </svg>
                                        </button>
                                        <span class="text-xs font-bold text-gray-900 px-1.5 min-w-[18px] text-center tabular-nums" x-text="item.qty"></span>
                                        <button
                                            type="button"
                                            @click="increaseQty(item)"
                                            :disabled="item.qty >= item.stock"
                                            class="w-7 h-7 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition cursor-pointer"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Tombol Tambah Barang Lain -->
                <a href="{{ route('cashier.index') }}"
                    class="w-full py-3 rounded-2xl border border-dashed border-gray-300 bg-white/50 hover:bg-white text-gray-700 text-xs font-bold flex items-center justify-center gap-1.5 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.2]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Barang Lain</span>
                </a>
            </div>

            <!-- 4. Card METODE PEMBAYARAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">METODE PEMBAYARAN</span>

                <div class="grid grid-cols-3 gap-2">
                    <button type="button"
                        @click="setPaymentMode('tunai')"
                        :class="paymentMode === 'tunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70'"
                        class="py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer">
                        Tunai
                    </button>
                    <button type="button"
                        @click="setPaymentMode('nontunai')"
                        :class="paymentMode === 'nontunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70'"
                        class="py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer">
                        Non-tunai
                    </button>
                    <button type="button"
                        @click="setPaymentMode('kasbon')"
                        :class="paymentMode === 'kasbon' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70'"
                        class="py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer">
                        Kasbon
                    </button>
                </div>

                <div x-show="paymentMode === 'kasbon' && !selectedCustomer" x-cloak class="bg-amber-50 border border-amber-200/70 rounded-xl p-2.5 flex items-center justify-between gap-2 text-[11px] text-amber-900">
                    <span>Pilih pelanggan terdaftar agar kasbon rapi tercatat.</span>
                    <button type="button" @click="showCustomerModal = true" class="font-bold underline shrink-0 cursor-pointer">Pilih</button>
                </div>
            </div>

            <!-- 5. Card Ringkasan Tagihan -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Jenis Produk</span>
                    <span class="font-bold text-gray-900" x-text="totalUniqueCount + ' Jenis'"></span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Jumlah Barang</span>
                    <span class="font-bold text-gray-900" x-text="totalItemCount + ' Item'"></span>
                </div>
                <div class="pt-2.5 border-t border-gray-100 flex items-baseline justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">TOTAL TAGIHAN</span>
                    <span class="text-xl font-black text-gray-900 tabular-nums" x-text="'Rp ' + formatRupiah(totalCartPrice)"></span>
                </div>
            </div>

            <!-- 6. Tombol Lanjut ke Pembayaran -->
            <button
                type="button"
                @click="openPaymentDrawer()"
                class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
            >
                <span>Lanjut ke Pembayaran</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </div>

        <!-- Drawer: Pilih Pelanggan & Tipe Layanan -->
        <div x-show="showCustomerModal" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="showCustomerModal" x-transition.opacity @click="showCustomerModal = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Pelanggan &amp; Layanan</h3>
                        <p class="text-[11px] text-gray-400">Pilih pelanggan dan jenis pengambilan pesanan</p>
                    </div>
                    <button type="button" @click="showCustomerModal = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    <!-- Tipe Pesanan -->
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">TIPE PESANAN</span>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="orderType = 'direct'; persist()"
                                :class="orderType === 'direct' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'"
                                class="p-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                                Langsung di Toko
                            </button>
                            <button type="button" @click="orderType = 'delivery'; persist()"
                                :class="orderType === 'delivery' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'"
                                class="p-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                                Antar / Titip
                            </button>
                        </div>
                        <div x-show="orderType === 'delivery'" x-cloak class="pt-1">
                            <input type="text" x-model="deliveryAddress" @input="persist()" placeholder="Alamat pengantaran..."
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>
                    </div>

                    <!-- Pelanggan Umum (Walk-in) -->
                    <div class="space-y-2">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PEMBELI UMUM</span>
                        <div class="p-3 rounded-2xl border transition"
                            :class="customerType === 'umum' ? 'border-[#173628] bg-emerald-50/40' : 'border-gray-200 bg-white'">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-bold text-gray-900">Pelanggan Umum (Walk-in)</span>
                                <button type="button" @click="selectWalkIn()"
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-lg cursor-pointer"
                                    :class="customerType === 'umum' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'">
                                    <span x-text="customerType === 'umum' ? 'Dipilih' : 'Pilih'"></span>
                                </button>
                            </div>
                            <input type="text" x-model="customerName" @focus="selectWalkIn()" @input="persist()"
                                placeholder="Nama pembeli opsional (misal: Mas Joko)"
                                class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>
                    </div>

                    <!-- Pelanggan Terdaftar -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN TERDAFTAR</span>
                            <button type="button" @click="showQuickAddCustomer = !showQuickAddCustomer" class="text-xs font-bold text-[#173628] hover:underline cursor-pointer">
                                <span x-text="showQuickAddCustomer ? 'Batal' : '+ Pelanggan Baru'"></span>
                            </button>
                        </div>

                        <!-- Quick Add Form -->
                        <div x-show="showQuickAddCustomer" x-cloak class="p-3 rounded-2xl bg-gray-50 border border-gray-200 space-y-2">
                            <p x-show="quickAddError" x-text="quickAddError" class="text-[11px] text-rose-600 font-semibold"></p>
                            <input type="text" x-model="newCustName" placeholder="Nama pelanggan *" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <input type="text" x-model="newCustPhone" placeholder="No. HP (opsional, maks 13 digit)" maxlength="13" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <input type="text" x-model="newCustAddress" placeholder="Alamat (opsional)" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <button type="button" @click="saveQuickCustomer()" :disabled="isSavingCustomer"
                                class="w-full py-2 bg-[#173628] text-white text-xs font-bold rounded-xl cursor-pointer disabled:opacity-50">
                                <span x-text="isSavingCustomer ? 'Menyimpan...' : 'Simpan & Pilih Pelanggan'"></span>
                            </button>
                        </div>

                        <input type="text" x-model="customerSearch" placeholder="Cari nama atau no. HP..."
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]">

                        <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden max-h-56 overflow-y-auto">
                            <template x-for="cust in filteredCustomers" :key="cust.id">
                                <button type="button" @click="selectRegisteredCustomer(cust)"
                                    class="w-full p-3 flex items-center justify-between gap-2 text-left hover:bg-gray-50 transition cursor-pointer"
                                    :class="customerType === 'registered' && customerId == cust.id ? 'bg-emerald-50/60' : 'bg-white'">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] font-bold text-[11px] flex items-center justify-center shrink-0" x-text="cust.initials"></div>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-gray-900 truncate" x-text="cust.name"></p>
                                            <p class="text-[10px] text-gray-400 truncate" x-text="(cust.phone || 'Tanpa No. HP') + ' • ' + cust.transactions_count + ' transaksi'"></p>
                                        </div>
                                    </div>
                                    <span x-show="cust.unpaid_kasbon > 0" class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-800 shrink-0"
                                        x-text="'Kasbon Rp ' + formatRupiah(cust.unpaid_kasbon)"></span>
                                </button>
                            </template>
                            <div x-show="filteredCustomers.length === 0" class="p-4 text-center text-xs text-gray-400">
                                Pelanggan tidak ditemukan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Drawer: Konfirmasi & Pembayaran -->
        <div x-show="showPaymentDrawer" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div x-show="showPaymentDrawer" x-transition.opacity @click="showPaymentDrawer = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Konfirmasi Pembayaran</h3>
                        <p class="text-[11px] text-gray-400" x-text="'Pelanggan: ' + customerDisplayTitle"></p>
                    </div>
                    <button type="button" @click="showPaymentDrawer = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <form action="{{ route('cashier.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="cart">
                    <input type="hidden" name="customer_type" :value="customerType">
                    <input type="hidden" name="customer_id" :value="customerId">
                    <input type="hidden" name="customer_name" :value="customerName">
                    <input type="hidden" name="order_type" :value="orderType">
                    <input type="hidden" name="delivery_address" :value="deliveryAddress">
                    <input type="hidden" name="payment_type" :value="backendPaymentType">
                    <input type="hidden" name="payment_method" :value="backendPaymentMethod">

                    <template x-for="item in cartItems" :key="item.id">
                        <div>
                            <input type="hidden" :name="'items[' + item.id + '][product_id]'" :value="item.id">
                            <input type="hidden" :name="'items[' + item.id + '][quantity]'" :value="item.qty">
                        </div>
                    </template>

                    <!-- Total Banner -->
                    <div class="bg-[#173628] text-white rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-emerald-200/80 uppercase tracking-wider block">Total Tagihan</span>
                            <span class="text-2xl font-black tabular-nums" x-text="'Rp ' + formatRupiah(totalCartPrice)"></span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10 border border-white/15"
                            x-text="paymentMode === 'tunai' ? 'TUNAI' : (paymentMode === 'nontunai' ? 'NON-TUNAI' : 'KASBON')"></span>
                    </div>

                    <!-- Panel TUNAI -->
                    <div x-show="paymentMode === 'tunai'" class="bg-gray-50 p-3.5 rounded-2xl border border-gray-100 space-y-3">
                        <div>
                            <label class="text-[10px] font-bold text-gray-500 uppercase">UANG YANG DITERIMA (RP)</label>
                            <input
                                type="number"
                                name="paid_amount"
                                x-model="paidAmount"
                                min="0"
                                class="w-full bg-white border border-gray-200 text-gray-900 text-base font-black rounded-xl px-3.5 py-2.5 mt-1 focus:outline-none focus:border-[#173628] tabular-nums"
                            >
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" @click="paidAmount = totalCartPrice"
                                class="text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer">
                                Uang Pas
                            </button>
                            <template x-for="nom in quickCashNominals" :key="nom">
                                <button type="button" x-show="nom >= totalCartPrice" @click="paidAmount = nom"
                                    class="text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer"
                                    x-text="'Rp ' + formatRupiah(nom)"></button>
                            </template>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-gray-200/70 text-xs">
                            <span class="text-gray-500 font-semibold">Kembalian</span>
                            <span class="font-black text-base tabular-nums"
                                :class="paidAmount >= totalCartPrice ? 'text-emerald-700' : 'text-rose-600'"
                                x-text="paidAmount >= totalCartPrice ? ('Rp ' + formatRupiah(calculatedChange)) : 'Uang kurang'"></span>
                        </div>
                    </div>

                    <!-- Panel NON-TUNAI -->
                    <div x-show="paymentMode === 'nontunai'" x-cloak class="space-y-2.5">
                        <span class="text-[10px] font-bold text-gray-500 uppercase block">PILIH KANAL NON-TUNAI</span>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="nonTunaiMethod = 'qris'; persist()"
                                :class="nonTunaiMethod === 'qris' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'"
                                class="p-3 rounded-xl border text-xs font-bold transition cursor-pointer">
                                QRIS
                            </button>
                            <button type="button" @click="nonTunaiMethod = 'transfer'; persist()"
                                :class="nonTunaiMethod === 'transfer' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'"
                                class="p-3 rounded-xl border text-xs font-bold transition cursor-pointer">
                                Transfer Bank
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-500 bg-gray-50 rounded-xl p-2.5 border border-gray-100">
                            Pastikan dana sudah diterima lunas sebelum menyelesaikan transaksi.
                        </p>
                    </div>

                    <!-- Panel KASBON -->
                    <div x-show="paymentMode === 'kasbon'" x-cloak class="bg-amber-50/70 p-3.5 rounded-2xl border border-amber-200/80 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-amber-900 font-medium">Atas Nama</span>
                            <span class="font-bold text-amber-950" x-text="customerDisplayTitle"></span>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold text-amber-900 uppercase block">Jatuh Tempo Kasbon</label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="dueDate = defaultDueDate(7); persist()" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">7 Hari</button>
                                <button type="button" @click="dueDate = defaultDueDate(14); persist()" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">14 Hari</button>
                                <button type="button" @click="dueDate = defaultDueDate(30); persist()" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">30 Hari</button>
                            </div>
                            <input type="date" name="due_date" x-model="dueDate" @change="persist()"
                                class="w-full bg-white border border-amber-200 text-gray-900 text-xs rounded-xl px-3 py-2 focus:outline-none focus:border-amber-600">
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="totalItemCount === 0 || (paymentMode === 'tunai' && parseFloat(paidAmount || 0) < totalCartPrice)"
                        class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span x-text="paymentMode === 'kasbon' ? 'Catat Sebagai Kasbon' : 'Selesaikan Transaksi'"></span>
                    </button>
                </form>
            </div>
        </div>

        @include('cashier.partials.receipt-modal')
    </div>
</x-app-layout>
