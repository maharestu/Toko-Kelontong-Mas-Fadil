<x-app-layout :title="'Keranjang - '.config('app.name')" active="keranjang">
    @php
        $paymentMode = $cartState['payment_mode'];
        $nonTunaiMethod = $cartState['non_tunai_method'];
        $orderType = $cartState['order_type'];
        $customerType = $cartState['customer_type'];
        $backendPaymentType = $paymentMode === 'kasbon' ? 'kredit' : 'langsung';
        $backendPaymentMethod = $paymentMode === 'nontunai' ? $nonTunaiMethod : 'cash';
        $openCustomerDrawer = (bool) session('open_customer_drawer', false);
        $openQuickAdd = (bool) session('open_quick_add', false);
    @endphp

    <div class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Keranjang -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Keranjang</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5">
                    Nota {{ $nextNotaCode }} &bull; <span>{{ $totalItemCount }} Item</span>
                </p>
            </div>

            @if ($totalItemCount > 0)
                <form method="POST" action="{{ route('cashier.cart.clear') }}">
                    @csrf
                    <button
                        type="submit"
                        class="bg-rose-50 hover:bg-rose-100 active:scale-95 text-rose-700 border border-rose-200/70 text-xs font-semibold px-3 py-2 rounded-xl inline-flex items-center gap-1.5 transition cursor-pointer shrink-0"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                        <span>Kosongkan</span>
                    </button>
                </form>
            @endif
        </div>

        @if ($totalItemCount === 0)
            <!-- Empty State saat Keranjang Kosong -->
            <div class="bg-white rounded-2xl p-8 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-3 my-4">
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
        @endif

        <!-- Konten Keranjang -->
        <div class="{{ $totalItemCount === 0 ? 'hidden' : 'space-y-4' }}">

            <!-- 2. Card PELANGGAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN</span>
                    @if ($orderType === 'delivery')
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            ANTAR / TITIP
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#173628] border border-emerald-100 font-bold text-xs flex items-center justify-center shrink-0">
                            {{ $customerDisplayInitials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate">{{ $customerDisplayTitle }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ $customerDisplaySubtitle }}</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onclick="openCartDrawer('customer-drawer')"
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
                        DAFTAR PESANAN ({{ $totalUniqueCount }} JENIS PRODUK)
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                        STOK TERVERIFIKASI
                    </span>
                </div>

                <!-- Item Cards -->
                <div class="space-y-2.5">
                    @foreach ($cartItems as $item)
                        <div class="bg-white rounded-2xl p-3.5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-start gap-3">
                            <!-- Thumbnail atau Inisial -->
                            <div class="w-12 h-12 rounded-xl bg-gray-100 border border-gray-100 flex items-center justify-center overflow-hidden shrink-0 text-gray-600 font-bold text-xs">
                                @if ($item['image_url'])
                                    <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover">
                                @else
                                    <span>{{ $item['initials'] }}</span>
                                @endif
                            </div>

                            <!-- Info + Stepper + Subtotal -->
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-xs sm:text-sm font-bold text-gray-900 leading-snug truncate">{{ $item['name'] }}</h3>
                                        <p class="text-[11px] text-gray-400 mt-0.5 tabular-nums">
                                            @ Rp {{ number_format($item['price'], 0, ',', '.') }} / {{ $item['unit'] }}
                                            &bull; Maks. {{ $item['stock'] }} {{ $item['unit'] }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[10px] text-gray-400 block leading-tight">Subtotal</span>
                                        <span class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="inline-flex items-center gap-1.5 bg-gray-50 p-0.5 rounded-xl border border-gray-100">
                                        <form method="POST" action="{{ route('cashier.cart.decrease', $item['id']) }}" class="js-preserve-scroll">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="cart">
                                            <button
                                                type="submit"
                                                class="w-7 h-7 rounded-lg bg-white hover:bg-gray-200 active:scale-90 text-gray-700 flex items-center justify-center font-bold text-xs shadow-xs transition cursor-pointer"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                                </svg>
                                            </button>
                                        </form>
                                        <span class="text-xs font-bold text-gray-900 px-1.5 min-w-[18px] text-center tabular-nums">{{ $item['qty'] }}</span>
                                        <form method="POST" action="{{ route('cashier.cart.add', $item['id']) }}" class="js-preserve-scroll">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="cart">
                                            <button
                                                type="submit"
                                                @disabled($item['qty'] >= $item['stock'])
                                                class="w-7 h-7 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition cursor-pointer"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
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
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-preserve-scroll">
                        @csrf
                        <input type="hidden" name="payment_mode" value="tunai">
                        <button type="submit"
                            class="w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'tunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}">
                            Tunai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-preserve-scroll">
                        @csrf
                        <input type="hidden" name="payment_mode" value="nontunai">
                        <button type="submit"
                            class="w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'nontunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}">
                            Non-tunai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-preserve-scroll">
                        @csrf
                        <input type="hidden" name="payment_mode" value="kasbon">
                        <button type="submit"
                            class="w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'kasbon' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}">
                            Kasbon
                        </button>
                    </form>
                </div>

                @if ($paymentMode === 'kasbon' && ! $selectedCustomer)
                    <div class="bg-amber-50 border border-amber-200/70 rounded-xl p-2.5 flex items-center justify-between gap-2 text-[11px] text-amber-900">
                        <span>Pilih pelanggan terdaftar agar kasbon rapi tercatat.</span>
                        <button type="button" onclick="openCartDrawer('customer-drawer')" class="font-bold underline shrink-0 cursor-pointer">Pilih</button>
                    </div>
                @endif
            </div>

            <!-- 5. Card Ringkasan Tagihan -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Jenis Produk</span>
                    <span class="font-bold text-gray-900">{{ $totalUniqueCount }} Jenis</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Jumlah Barang</span>
                    <span class="font-bold text-gray-900">{{ $totalItemCount }} Item</span>
                </div>
                <div class="pt-2.5 border-t border-gray-100 flex items-baseline justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">TOTAL TAGIHAN</span>
                    <span class="text-xl font-black text-gray-900 tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 6. Tombol Lanjut ke Pembayaran -->
            <button
                type="button"
                onclick="openCartDrawer('payment-drawer')"
                class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
            >
                <span>Lanjut ke Pembayaran</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </div>

        <!-- Drawer: Pilih Pelanggan & Tipe Layanan -->
        <div id="customer-drawer" class="fixed inset-0 z-50 overflow-hidden {{ $openCustomerDrawer ? '' : 'hidden' }}" role="dialog" aria-modal="true">
            <div onclick="closeCartDrawer('customer-drawer')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Pelanggan &amp; Layanan</h3>
                        <p class="text-[11px] text-gray-400">Pilih pelanggan dan jenis pengambilan pesanan</p>
                    </div>
                    <button type="button" onclick="closeCartDrawer('customer-drawer')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    <!-- Tipe Pesanan -->
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="space-y-1.5">
                        @csrf
                        <input type="hidden" name="keep_drawer_open" value="1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">TIPE PESANAN</span>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="order_type" value="direct" class="sr-only js-order-type-radio" @checked($orderType === 'direct')>
                                <div class="js-order-type-pill p-2.5 rounded-xl border text-xs font-bold text-center transition {{ $orderType === 'direct' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                                    Langsung di Toko
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="order_type" value="delivery" class="sr-only js-order-type-radio" @checked($orderType === 'delivery')>
                                <div class="js-order-type-pill p-2.5 rounded-xl border text-xs font-bold text-center transition {{ $orderType === 'delivery' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                                    Antar / Titip
                                </div>
                            </label>
                        </div>
                        <div id="delivery-address-wrapper" class="pt-1 space-y-2 {{ $orderType === 'delivery' ? '' : 'hidden' }}">
                            <input type="text" name="delivery_address" value="{{ $cartState['delivery_address'] }}" placeholder="Alamat pengantaran..."
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>
                        <button type="submit" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-xl transition cursor-pointer">
                            Simpan Tipe Pesanan
                        </button>
                    </form>

                    <!-- Pelanggan Umum (Walk-in) -->
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="space-y-2">
                        @csrf
                        <input type="hidden" name="customer_type" value="umum">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">PEMBELI UMUM</span>
                        <div class="p-3 rounded-2xl border transition {{ $customerType === 'umum' ? 'border-[#173628] bg-emerald-50/40' : 'border-gray-200 bg-white' }}">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-bold text-gray-900">Pelanggan Umum (Walk-in)</span>
                                <button type="submit"
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-lg cursor-pointer {{ $customerType === 'umum' ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $customerType === 'umum' ? 'Dipilih' : 'Pilih' }}
                                </button>
                            </div>
                            <input type="text" name="customer_name" value="{{ $customerType === 'umum' ? $cartState['customer_name'] : '' }}"
                                placeholder="Nama pembeli opsional (misal: Mas Joko)"
                                class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>
                    </form>

                    <!-- Pelanggan Terdaftar -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN TERDAFTAR</span>
                            <button type="button" id="toggle-quick-add-btn" onclick="toggleQuickAddForm()" class="text-xs font-bold text-[#173628] hover:underline cursor-pointer">
                                {{ $openQuickAdd ? 'Batal' : '+ Pelanggan Baru' }}
                            </button>
                        </div>

                        <!-- Quick Add Form -->
                        <form id="quick-add-customer-form" method="POST" action="{{ route('cashier.cart.quick-customer') }}"
                            class="p-3 rounded-2xl bg-gray-50 border border-gray-200 space-y-2 {{ $openQuickAdd ? '' : 'hidden' }}">
                            @csrf
                            @if ($errors->any() && $openQuickAdd)
                                <p class="text-[11px] text-rose-600 font-semibold">{{ $errors->first() }}</p>
                            @endif
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama pelanggan *" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="No. HP (opsional, maks 13 digit)" maxlength="13" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <input type="text" name="address" value="{{ old('address') }}" placeholder="Alamat (opsional)" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs">
                            <button type="submit"
                                class="w-full py-2 bg-[#173628] text-white text-xs font-bold rounded-xl cursor-pointer">
                                Simpan &amp; Pilih Pelanggan
                            </button>
                        </form>

                        <input type="text" id="customer-drawer-search" placeholder="Cari nama atau no. HP..."
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]">

                        <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden max-h-56 overflow-y-auto">
                            @foreach ($customers as $cust)
                                <form method="POST" action="{{ route('cashier.cart.preferences') }}"
                                    class="js-customer-option"
                                    data-search="{{ mb_strtolower($cust['name'].' '.($cust['phone'] ?? '')) }}">
                                    @csrf
                                    <input type="hidden" name="customer_type" value="registered">
                                    <input type="hidden" name="customer_id" value="{{ $cust['id'] }}">
                                    <button type="submit"
                                        class="w-full p-3 flex items-center justify-between gap-2 text-left hover:bg-gray-50 transition cursor-pointer {{ $customerType === 'registered' && (int) $cartState['customer_id'] === (int) $cust['id'] ? 'bg-emerald-50/60' : 'bg-white' }}">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] font-bold text-[11px] flex items-center justify-center shrink-0">{{ $cust['initials'] }}</div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-900 truncate">{{ $cust['name'] }}</p>
                                                <p class="text-[10px] text-gray-400 truncate">{{ ($cust['phone'] ?: 'Tanpa No. HP').' • '.$cust['transactions_count'].' transaksi' }}</p>
                                            </div>
                                        </div>
                                        @if ($cust['unpaid_kasbon'] > 0)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-800 shrink-0">
                                                Kasbon Rp {{ number_format($cust['unpaid_kasbon'], 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                            <div id="customer-drawer-empty" class="p-4 text-center text-xs text-gray-400 {{ $customers->isEmpty() ? '' : 'hidden' }}">
                                Pelanggan tidak ditemukan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Drawer: Konfirmasi & Pembayaran -->
        <div id="payment-drawer" class="fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
            <div onclick="closeCartDrawer('payment-drawer')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Konfirmasi Pembayaran</h3>
                        <p class="text-[11px] text-gray-400">Pelanggan: {{ $customerDisplayTitle }}</p>
                    </div>
                    <button type="button" onclick="closeCartDrawer('payment-drawer')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <form action="{{ route('cashier.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="cart">
                    <input type="hidden" name="customer_type" value="{{ $customerType }}">
                    <input type="hidden" name="customer_id" value="{{ $cartState['customer_id'] ?? '' }}">
                    <input type="hidden" name="customer_name" value="{{ $cartState['customer_name'] ?? '' }}">
                    <input type="hidden" name="order_type" value="{{ $orderType }}">
                    <input type="hidden" name="delivery_address" value="{{ $cartState['delivery_address'] ?? '' }}">
                    <input type="hidden" name="payment_type" value="{{ $backendPaymentType }}">
                    <input type="hidden" id="checkout-payment-method" name="payment_method" value="{{ $backendPaymentMethod }}">

                    @foreach ($cartItems as $item)
                        <input type="hidden" name="items[{{ $item['id'] }}][product_id]" value="{{ $item['id'] }}">
                        <input type="hidden" name="items[{{ $item['id'] }}][quantity]" value="{{ $item['qty'] }}">
                    @endforeach

                    <!-- Total Banner -->
                    <div class="bg-[#173628] text-white rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-emerald-200/80 uppercase tracking-wider block">Total Tagihan</span>
                            <span class="text-2xl font-black tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10 border border-white/15">
                            {{ $paymentMode === 'tunai' ? 'TUNAI' : ($paymentMode === 'nontunai' ? 'NON-TUNAI' : 'KASBON') }}
                        </span>
                    </div>

                    @if ($paymentMode === 'tunai')
                        <!-- Panel TUNAI -->
                        <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-100 space-y-3">
                            <div>
                                <label for="paid_amount_input" class="text-[10px] font-bold text-gray-500 uppercase">UANG YANG DITERIMA (RP)</label>
                                <input
                                    type="number"
                                    id="paid_amount_input"
                                    name="paid_amount"
                                    value="{{ (int) $totalCartPrice }}"
                                    min="0"
                                    class="w-full bg-white border border-gray-200 text-gray-900 text-base font-black rounded-xl px-3.5 py-2.5 mt-1 focus:outline-none focus:border-[#173628] tabular-nums"
                                >
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button type="button" onclick="setPaidAmount({{ (int) $totalCartPrice }})"
                                    class="text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer">
                                    Uang Pas
                                </button>
                                @foreach ($quickCashNominals as $nom)
                                    @if ($nom >= $totalCartPrice)
                                        <button type="button" onclick="setPaidAmount({{ $nom }})"
                                            class="text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer">
                                            Rp {{ number_format($nom, 0, ',', '.') }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-gray-200/70 text-xs">
                                <span class="text-gray-500 font-semibold">Kembalian</span>
                                <span id="change-amount-label" class="font-black text-base tabular-nums text-emerald-700">Rp 0</span>
                            </div>
                        </div>
                    @elseif ($paymentMode === 'nontunai')
                        <!-- Panel NON-TUNAI -->
                        <div class="space-y-2.5">
                            <span class="text-[10px] font-bold text-gray-500 uppercase block">PILIH KANAL NON-TUNAI</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" data-nontunai-method="qris" onclick="selectNonTunaiMethod('qris')"
                                    class="js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer {{ $nonTunaiMethod === 'qris' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                                    QRIS
                                </button>
                                <button type="button" data-nontunai-method="transfer" onclick="selectNonTunaiMethod('transfer')"
                                    class="js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer {{ $nonTunaiMethod === 'transfer' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                                    Transfer Bank
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-500 bg-gray-50 rounded-xl p-2.5 border border-gray-100">
                                Pastikan dana sudah diterima lunas sebelum menyelesaikan transaksi.
                            </p>
                        </div>
                    @else
                        <!-- Panel KASBON -->
                        <div class="bg-amber-50/70 p-3.5 rounded-2xl border border-amber-200/80 space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-amber-900 font-medium">Atas Nama</span>
                                <span class="font-bold text-amber-950">{{ $customerDisplayTitle }}</span>
                            </div>

                            <div class="space-y-1.5">
                                <label for="kasbon_due_date" class="text-[10px] font-bold text-amber-900 uppercase block">Jatuh Tempo Kasbon</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="setKasbonDueDays(7)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">7 Hari</button>
                                    <button type="button" onclick="setKasbonDueDays(14)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">14 Hari</button>
                                    <button type="button" onclick="setKasbonDueDays(30)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">30 Hari</button>
                                </div>
                                <input type="date" id="kasbon_due_date" name="due_date" value="{{ $cartState['due_date'] }}"
                                    class="w-full bg-white border border-amber-200 text-gray-900 text-xs rounded-xl px-3 py-2 focus:outline-none focus:border-amber-600">
                            </div>
                        </div>
                    @endif

                    <button
                        type="submit"
                        id="checkout-submit-btn"
                        @disabled($totalItemCount === 0)
                        class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span>{{ $paymentMode === 'kasbon' ? 'Catat Sebagai Kasbon' : 'Selesaikan Transaksi' }}</span>
                    </button>
                </form>
            </div>
        </div>

        @include('cashier.partials.receipt-modal')
    </div>

    @push('scripts')
        <script>
            const TOTAL_CART_PRICE = {{ (float) $totalCartPrice }};
            const PAYMENT_MODE = @js($paymentMode);

            function openCartDrawer(id) {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.remove('hidden');
                }
            }

            function closeCartDrawer(id) {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                }
            }

            function toggleQuickAddForm() {
                const form = document.getElementById('quick-add-customer-form');
                const btn = document.getElementById('toggle-quick-add-btn');
                if (!form || !btn) return;
                const willShow = form.classList.contains('hidden');
                form.classList.toggle('hidden');
                btn.textContent = willShow ? 'Batal' : '+ Pelanggan Baru';
            }

            function formatRupiahNumber(amount) {
                return new Intl.NumberFormat('id-ID').format(Math.max(0, Number(amount) || 0));
            }

            function updateCashChange() {
                if (PAYMENT_MODE !== 'tunai') return;
                const input = document.getElementById('paid_amount_input');
                const label = document.getElementById('change-amount-label');
                const submitBtn = document.getElementById('checkout-submit-btn');
                if (!input || !label) return;

                const paid = parseFloat(input.value) || 0;
                if (paid >= TOTAL_CART_PRICE) {
                    label.textContent = 'Rp ' + formatRupiahNumber(paid - TOTAL_CART_PRICE);
                    label.className = 'font-black text-base tabular-nums text-emerald-700';
                    if (submitBtn) submitBtn.disabled = {{ $totalItemCount === 0 ? 'true' : 'false' }};
                } else {
                    label.textContent = 'Uang kurang';
                    label.className = 'font-black text-base tabular-nums text-rose-600';
                    if (submitBtn) submitBtn.disabled = true;
                }
            }

            function setPaidAmount(nominal) {
                const input = document.getElementById('paid_amount_input');
                if (!input) return;
                input.value = nominal;
                updateCashChange();
            }

            function selectNonTunaiMethod(method) {
                const hiddenInput = document.getElementById('checkout-payment-method');
                if (hiddenInput) hiddenInput.value = method;

                document.querySelectorAll('.js-nontunai-btn').forEach((btn) => {
                    const isActive = btn.dataset.nontunaiMethod === method;
                    btn.className = 'js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer ' + (
                        isActive ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'
                    );
                });
            }

            function setKasbonDueDays(days) {
                const input = document.getElementById('kasbon_due_date');
                if (!input) return;
                const d = new Date();
                d.setDate(d.getDate() + days);
                input.value = d.toISOString().slice(0, 10);
            }

            document.addEventListener('DOMContentLoaded', () => {
                const scrollKey = 'scroll_kasir_cart';
                const savedScroll = sessionStorage.getItem(scrollKey);
                if (savedScroll !== null) {
                    window.scrollTo(0, parseInt(savedScroll, 10) || 0);
                    sessionStorage.removeItem(scrollKey);
                }

                document.querySelectorAll('.js-preserve-scroll').forEach((form) => {
                    form.addEventListener('submit', () => {
                        sessionStorage.setItem(scrollKey, String(window.scrollY));
                    });
                });

                document.querySelectorAll('.js-order-type-radio').forEach((radio) => {
                    radio.addEventListener('change', () => {
                        const addrWrapper = document.getElementById('delivery-address-wrapper');
                        if (addrWrapper) {
                            addrWrapper.classList.toggle('hidden', radio.value !== 'delivery');
                        }
                        document.querySelectorAll('.js-order-type-radio').forEach((item) => {
                            const pill = item.parentElement?.querySelector('.js-order-type-pill');
                            if (!pill) return;
                            pill.className = 'js-order-type-pill p-2.5 rounded-xl border text-xs font-bold text-center transition ' + (
                                item.checked ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'
                            );
                        });
                    });
                });

                const customerSearch = document.getElementById('customer-drawer-search');
                if (customerSearch) {
                    customerSearch.addEventListener('input', () => {
                        const q = customerSearch.value.toLowerCase().trim();
                        let visibleCount = 0;
                        document.querySelectorAll('.js-customer-option').forEach((row) => {
                            const hay = row.dataset.search || '';
                            const match = !q || hay.includes(q);
                            row.classList.toggle('hidden', !match);
                            if (match) visibleCount++;
                        });
                        const emptyEl = document.getElementById('customer-drawer-empty');
                        if (emptyEl) {
                            emptyEl.classList.toggle('hidden', visibleCount > 0);
                        }
                    });
                }

                const paidInput = document.getElementById('paid_amount_input');
                if (paidInput) {
                    paidInput.addEventListener('input', updateCashChange);
                    updateCashChange();
                }

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        closeCartDrawer('customer-drawer');
                        closeCartDrawer('payment-drawer');
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
