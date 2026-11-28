<x-app-layout :title="'Kasir - '.config('app.name')" active="kasir">
    @php
        $cartStorageKey = 'tma_kasir_cart_'.(Auth::id() ?? 0);
        $productsPayload = $products->map(fn ($p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'category_id' => $p->category_id ?? 0,
            'category_name' => $p->category->name ?? 'Umum',
            'unit' => $p->unit ?? 'pcs',
            'stock' => (int) $p->stock,
            'price' => (float) $p->current_selling_price,
            'image_url' => $p->image_url,
        ])->values();
    @endphp

    <div x-data="{
        storageKey: @js($cartStorageKey),
        search: '',
        selectedCategory: 'all',
        cart: {},
        showReceiptModal: {{ session('sale_receipt') ? 'true' : 'false' }},
        products: {{ Js::from($productsPayload) }},

        init() {
            const shouldClearCart = {{ session('sale_receipt') ? 'true' : 'false' }};
            let state = this.readStorage();

            if (shouldClearCart) {
                state = this.defaultState();
                this.writeStorage(state);
            }

            const preCustomerId = {{ $preselectedCustomerId ? (int) $preselectedCustomerId : 'null' }};
            const prePayment = @js($preselectedPayment ?? '');

            if (preCustomerId) {
                state.customerType = 'registered';
                state.customerId = String(preCustomerId);
            }
            if (prePayment === 'kredit') {
                state.paymentMode = 'kasbon';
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
            state.items = validItems;
            this.writeStorage(state);
            this.notifyNav();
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
                dueDate: ''
            };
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

        syncCartToStorage() {
            const state = this.readStorage();
            state.items = { ...this.cart };
            this.writeStorage(state);
            this.notifyNav();
        },

        notifyNav() {
            window.dispatchEvent(new CustomEvent('kasir-cart-updated', {
                detail: { count: this.totalItemCount }
            }));
        },

        get filteredProducts() {
            return this.products.filter(p => {
                const matchCategory = (this.selectedCategory === 'all') || (p.category_id == this.selectedCategory);
                const query = this.search.toLowerCase().trim();
                const matchSearch = !query || p.name.toLowerCase().includes(query) || p.category_name.toLowerCase().includes(query);
                return matchCategory && matchSearch;
            });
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
            return Object.values(this.cart).filter(qty => qty > 0).length;
        },

        get totalCartPrice() {
            return this.cartItems.reduce((sum, item) => sum + item.subtotal, 0);
        },

        addToCart(product) {
            if (product.stock <= 0) return;
            const currentQty = this.cart[product.id] || 0;
            if (currentQty < product.stock) {
                this.cart[product.id] = currentQty + 1;
                this.syncCartToStorage();
            }
        },

        decreaseCart(product) {
            const currentQty = this.cart[product.id] || 0;
            if (currentQty > 1) {
                this.cart[product.id] = currentQty - 1;
            } else if (currentQty === 1) {
                delete this.cart[product.id];
            }
            this.syncCartToStorage();
        },

        formatRupiah(number) {
            return new Intl.NumberFormat('id-ID').format(number);
        }
    }" class="min-h-full flex flex-col justify-between">

        <!-- Konten Utama Halaman Kasir -->
        <div class="p-4 sm:p-5 space-y-3.5">

            <!-- 1. Header Judul & Status Kasir -->
            <div class="flex items-center justify-between pt-0.5">
                <div>
                    <h1 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Kasir</h1>
                    <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight leading-tight">Transaksi Toko</h2>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                        SIAP LAYANI
                    </span>
                </div>
            </div>

            <!-- 2. Search Bar -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                </div>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari nama produk..."
                    class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
                >
                <button
                    type="button"
                    x-show="search.length > 0"
                    x-cloak
                    @click="search = ''"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <!-- 3. Kategori Chips (Horizontal Scroll) -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 -mx-1 px-1">
                <button
                    type="button"
                    @click="selectedCategory = 'all'"
                    :class="selectedCategory === 'all'
                        ? 'bg-[#173628] text-white shadow-xs font-semibold'
                        : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                    class="text-xs px-4 py-2 rounded-xl flex-shrink-0 transition-all cursor-pointer"
                >
                    Semua
                </button>
                @foreach($categories as $category)
                    <button
                        type="button"
                        @click="selectedCategory = '{{ $category->id }}'"
                        :class="selectedCategory == '{{ $category->id }}'
                            ? 'bg-[#173628] text-white shadow-xs font-semibold'
                            : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'"
                        class="text-xs px-3.5 py-2 rounded-xl flex-shrink-0 transition-all cursor-pointer whitespace-nowrap"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            <!-- 4. Subheader Info Katalog -->
            <div class="flex items-center justify-between text-xs px-0.5 pt-1">
                <div class="text-gray-400 font-bold uppercase tracking-wider text-[10px] sm:text-[11px]">
                    KATALOG KASIR &bull; <span class="text-gray-600 font-extrabold" x-text="filteredProducts.length"></span> PRODUK AKTIF
                </div>
                <div class="flex items-center gap-1 text-[11px] font-semibold text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-amber-500 fill-amber-500" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                    </svg>
                    <span>Tap Cepat</span>
                </div>
            </div>

            <!-- 5. Grid Katalog Produk (2 Kolom) -->
            <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                <template x-for="product in filteredProducts" :key="product.id">
                    <div class="bg-white rounded-2xl p-2.5 sm:p-3 border border-gray-100 shadow-[0_2px_8px_-2px_rgba(0,0,0,0.04)] flex flex-col justify-between hover:border-gray-200 hover:shadow-md transition-all relative group">

                        <!-- Thumbnail Produk & Badge Overlay -->
                        <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-gray-50 border border-gray-100/80 mb-2 flex items-center justify-center">
                            <template x-if="product.image_url">
                                <img :src="product.image_url" :alt="product.name" class="w-full h-full object-cover">
                            </template>

                            <template x-if="!product.image_url">
                                <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-gray-50 to-gray-100/80 p-2 text-center select-none">
                                    <div class="w-9 h-9 rounded-xl bg-white border border-gray-200/60 shadow-xs flex items-center justify-center text-gray-500 mb-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-[1.6]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.3 7 8.7 5 8.7-5"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 22V12"/>
                                        </svg>
                                    </div>
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider truncate max-w-full" x-text="product.category_name"></span>
                                </div>
                            </template>

                            <!-- Badge Kiri Atas: 'X di keranjang' -->
                            <div
                                x-show="cart[product.id] > 0"
                                x-cloak
                                class="absolute top-1.5 left-1.5 bg-[#173628]/95 backdrop-blur-xs text-white text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-lg shadow-sm flex items-center gap-1 z-10 transition-all"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="8" cy="21" r="1"/>
                                    <circle cx="19" cy="21" r="1"/>
                                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                                </svg>
                                <span x-text="cart[product.id] + ' di keranjang'"></span>
                            </div>

                            <!-- Badge Kiri Atas: 'Stok Menipis' -->
                            <div
                                x-show="!cart[product.id] && product.stock <= 10 && product.stock > 0"
                                x-cloak
                                class="absolute top-1.5 left-1.5 bg-amber-600/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md shadow-xs flex items-center gap-1 z-10"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                                    <line x1="12" y1="9" x2="12" y2="13"/>
                                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                                <span>Stok Menipis</span>
                            </div>

                            <!-- Badge Kanan Bawah: 'Sisa X' -->
                            <div
                                x-show="product.stock > 0"
                                class="absolute bottom-1.5 right-1.5 bg-white/95 backdrop-blur-xs text-gray-800 text-[9px] font-bold px-1.5 py-0.5 rounded-md shadow-xs border border-gray-100 z-10"
                            >
                                <span x-text="'Sisa ' + product.stock + ' ' + (product.unit || 'pcs')"></span>
                            </div>

                            <!-- Overlay jika Stok Habis -->
                            <div
                                x-show="product.stock <= 0"
                                x-cloak
                                class="absolute inset-0 bg-gray-900/50 backdrop-blur-[1px] flex items-center justify-center z-20"
                            >
                                <span class="bg-gray-900/90 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-md tracking-wider uppercase shadow-xs">
                                    HABIS
                                </span>
                            </div>
                        </div>

                        <!-- Info Produk -->
                        <div class="space-y-1">
                            <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-gray-400 truncate">
                                <span x-text="product.category_name"></span> &bull; <span x-text="product.unit"></span>
                            </div>

                            <h3 class="text-xs sm:text-sm font-bold text-gray-900 leading-snug line-clamp-2 h-8 sm:h-9" :title="product.name" x-text="product.name"></h3>

                            <div class="pt-0.5">
                                <template x-if="product.stock > 10">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] sm:text-[10px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        <span x-text="product.stock > 30 ? 'Stok Cukup' : 'Tersedia'"></span>
                                    </span>
                                </template>
                                <template x-if="product.stock > 0 && product.stock <= 10">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] sm:text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        <span x-text="'Sisa ' + product.stock + ' ' + product.unit"></span>
                                    </span>
                                </template>
                                <template x-if="product.stock <= 0">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] sm:text-[10px] font-medium bg-rose-50 text-rose-800 border border-rose-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        <span>Stok Kosong</span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Baris Bawah: Harga & Tombol Stepper -->
                        <div class="flex items-end justify-between gap-1.5 mt-2.5 pt-2 border-t border-gray-50">
                            <div class="min-w-0">
                                <span class="text-[9px] text-gray-400 block leading-tight">Harga Satuan</span>
                                <span class="text-xs sm:text-sm font-extrabold text-gray-900 tracking-tight block truncate tabular-nums" x-text="'Rp ' + formatRupiah(product.price)"></span>
                            </div>

                            <div class="shrink-0">
                                <template x-if="!cart[product.id] || cart[product.id] === 0">
                                    <button
                                        type="button"
                                        @click="addToCart(product)"
                                        :disabled="product.stock <= 0"
                                        class="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed text-gray-800 flex items-center justify-center font-bold text-sm transition-all cursor-pointer shadow-2xs"
                                        title="Tambah ke Keranjang"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </button>
                                </template>

                                <template x-if="cart[product.id] > 0">
                                    <div class="flex items-center gap-1 bg-gray-50 p-0.5 rounded-xl border border-gray-100 shadow-2xs">
                                        <button
                                            type="button"
                                            @click="decreaseCart(product)"
                                            class="w-6 h-6 rounded-lg bg-white hover:bg-gray-200 active:scale-90 text-gray-700 flex items-center justify-center font-bold text-xs shadow-xs transition-all cursor-pointer"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                            </svg>
                                        </button>

                                        <span class="text-xs font-bold text-gray-900 px-1 min-w-[14px] text-center tabular-nums" x-text="cart[product.id]"></span>

                                        <button
                                            type="button"
                                            @click="addToCart(product)"
                                            :disabled="cart[product.id] >= product.stock"
                                            class="w-6 h-6 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition-all cursor-pointer"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                            </svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                    </div>
                </template>
            </div>

            <!-- Pesan jika Pencarian / Filter Kosong -->
            <div x-show="filteredProducts.length === 0" x-cloak class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 my-4 shadow-2xs">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <p class="text-sm font-semibold text-gray-700">Produk Tidak Ditemukan</p>
                <p class="text-xs text-gray-400 mt-0.5">Coba gunakan kata kunci pencarian lain atau pilih kategori Semua.</p>
            </div>
        </div>

        <!-- 6. Floating Cart Bar (Sticky di atas Bottom Navigation) -->
        <div
            x-show="totalItemCount > 0"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-6"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-6"
            class="sticky bottom-16 sm:bottom-18 z-30 px-3.5 pb-2 pt-1"
        >
            <div class="bg-[#173628] text-white rounded-2xl p-3 sm:p-3.5 shadow-[0_8px_25px_-5px_rgba(23,54,40,0.6)] border border-emerald-950/40 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0 border border-white/10">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="8" cy="21" r="1"/>
                            <circle cx="19" cy="21" r="1"/>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                        </svg>
                        <span
                            class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-500 text-white font-black text-[10px] flex items-center justify-center ring-2 ring-[#173628] shadow-xs tabular-nums"
                            x-text="totalItemCount"
                        ></span>
                    </div>

                    <div class="min-w-0">
                        <p class="text-[10px] sm:text-[11px] text-emerald-200/90 font-medium truncate" x-text="totalItemCount + ' Item (' + totalUniqueCount + ' Jenis Produk)'"></p>
                        <p class="text-base sm:text-lg font-black tracking-tight text-white leading-tight tabular-nums" x-text="'Rp ' + formatRupiah(totalCartPrice)"></p>
                    </div>
                </div>

                <a
                    href="{{ route('cashier.cart') }}"
                    class="bg-white hover:bg-gray-100 active:scale-95 text-[#173628] text-xs font-bold px-4 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition-all shrink-0 cursor-pointer"
                >
                    <span>Keranjang</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Modal Nota / Struk Sukses Transaksi -->
        @include('cashier.partials.receipt-modal')
    </div>
</x-app-layout>
