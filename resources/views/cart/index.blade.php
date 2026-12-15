<x-app-layout :title="'Keranjang - '.config('app.name')" active="keranjang">
    @php
        $paymentMode = $cartState['payment_mode'];
        $nonTunaiMethod = $cartState['non_tunai_method'];
        $orderType = $cartState['order_type'];
        $customerType = $cartState['customer_type'];
        $backendPaymentType = $paymentMode === 'kasbon' ? 'kredit' : 'langsung';
        $backendPaymentMethod = $paymentMode === 'nontunai' ? $nonTunaiMethod : 'cash';
        $openCustomerDrawer = (bool) session('open_customer_drawer', false);
    @endphp

    <div
        id="kasir-cart-page"
        data-page="kasir-cart"
        data-total-price="{{ (float) $totalCartPrice }}"
        data-total-items="{{ (int) $totalItemCount }}"
        data-payment-mode="{{ $paymentMode }}"
        data-non-tunai-method="{{ $nonTunaiMethod }}"
        data-order-type="{{ $orderType }}"
        data-courier-id="{{ $cartState['courier_id'] ?? '' }}"
        data-customer-type="{{ $customerType }}"
        data-customer-id="{{ $cartState['customer_id'] ?? '' }}"
        data-preferences-url="{{ route('cashier.cart.preferences') }}"
        class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-6"
    >

        <!-- 1. Header Keranjang -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Keranjang</h1>
                <p id="cart-nota-code" class="text-xs text-gray-500 font-medium mt-0.5">
                    Nota {{ $nextNotaCode }}
                </p>
            </div>

            <form id="cart-clear-form" method="POST" action="{{ route('cashier.cart.clear') }}" class="{{ $totalItemCount > 0 ? '' : 'hidden' }}">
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
        </div>

        <!-- Empty State saat Keranjang Kosong -->
        <div id="cart-empty-state" class="bg-white rounded-2xl p-8 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-3 my-4 lg:my-8 max-w-lg mx-auto {{ $totalItemCount === 0 ? '' : 'hidden' }}">
            <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="8" cy="21" r="1"/>
                    <circle cx="19" cy="21" r="1"/>
                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900">Keranjang Masih Kosong</h2>
            </div>
            <a href="{{ route('cashier.index') }}"
                class="inline-flex items-center justify-center gap-2 bg-[#173628] hover:bg-[#10271c] text-white text-xs font-bold px-5 py-3 rounded-xl shadow-xs transition">
                <span>Buka Katalog Kasir</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- Konten Keranjang -->
        <div id="cart-filled-content" class="{{ $totalItemCount === 0 ? 'hidden' : '' }}">
            <div class="grid grid-cols-1 lg:grid-cols-12 lg:grid-rows-[auto_auto_1fr] gap-4 lg:gap-x-6 lg:gap-y-4 items-start">
            <div class="space-y-4 lg:col-span-5 lg:col-start-8 lg:row-start-1">
            <!-- 2. Card PELANGGAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN</span>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div id="cart-customer-initials" class="w-10 h-10 rounded-full bg-emerald-50 text-[#173628] border border-emerald-100 font-bold text-xs flex items-center justify-center shrink-0">
                            {{ $customerDisplayInitials }}
                        </div>
                        <div class="min-w-0">
                            <p id="cart-customer-title" class="text-sm font-bold text-gray-900 truncate">{{ $customerDisplayTitle }}</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        data-open-drawer="customer-drawer"
                        class="bg-gray-100 hover:bg-gray-200 active:scale-95 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-xl transition cursor-pointer shrink-0"
                    >
                        Ganti
                    </button>
                </div>
            </div>

            <!-- 2b. Card TIPE LAYANAN & PENGIRIMAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">TIPE LAYANAN</span>

                <div class="grid grid-cols-2 gap-2">
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-order-type-form" data-order-type="direct">
                        @csrf
                        <input type="hidden" name="order_type" value="direct">
                        <button type="submit"
                            class="js-order-type-btn w-full py-2.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer {{ $orderType === 'direct' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-order-type="direct">
                            Langsung di Toko
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-order-type-form" data-order-type="delivery">
                        @csrf
                        <input type="hidden" name="order_type" value="delivery">
                        <button type="submit"
                            class="js-order-type-btn w-full py-2.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer {{ $orderType === 'delivery' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-order-type="delivery">
                            Antar Kurir
                        </button>
                    </form>
                </div>

                <div id="cart-delivery-fields" class="space-y-3 pt-1 {{ $orderType === 'delivery' ? '' : 'hidden' }}">
                    <div>
                        <label for="cart-delivery-address-input" class="text-[10px] font-bold text-gray-500 uppercase block mb-1">
                            ALAMAT PENGIRIMAN <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="cart-delivery-address-input"
                            rows="2"
                            placeholder="Masukkan alamat lengkap tujuan pengantaran..."
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]"
                        >{{ $cartState['delivery_address'] ?? '' }}</textarea>
                    </div>

                    <div>
                        <label for="cart-courier-select" class="text-[10px] font-bold text-gray-500 uppercase block mb-1">
                            TUGASKAN KURIR (OPSIONAL)
                        </label>
                        <select
                            id="cart-courier-select"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]"
                        >
                            <option value="">Biarkan tersedia untuk diambil kurir</option>
                            @foreach ($couriers ?? [] as $courier)
                                <option value="{{ $courier->id }}" @selected((int) ($cartState['courier_id'] ?? 0) === (int) $courier->id)>
                                    {{ $courier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            </div>

            <!-- 3. Section DAFTAR PESANAN -->
            <div class="space-y-2.5 lg:col-span-7 lg:col-start-1 lg:row-start-1 lg:row-span-3">
                <div class="flex items-center justify-between px-0.5">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        DAFTAR PESANAN
                    </span>
                </div>

                <!-- Item Cards -->
                <div id="cart-items-list" class="space-y-2.5">
                    @foreach ($cartItems as $item)
                        <div
                            class="js-cart-item-card bg-white rounded-2xl p-3.5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-start gap-3"
                            data-product-id="{{ $item['id'] }}"
                            data-stock="{{ (int) $item['stock'] }}"
                            data-price="{{ (float) $item['price'] }}"
                            data-qty="{{ (int) $item['qty'] }}"
                        >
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
                                            Rp {{ number_format($item['price'], 0, ',', '.') }} / {{ $item['unit'] }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[10px] text-gray-400 block leading-tight">Subtotal</span>
                                        <span class="js-cart-item-subtotal text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="inline-flex items-center gap-1.5 bg-gray-50 p-0.5 rounded-xl border border-gray-100">
                                        <form method="POST" action="{{ route('cashier.cart.decrease', $item['id']) }}" class="js-cart-page-item-form" data-action="decrease" data-product-id="{{ $item['id'] }}">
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
                                        <span class="js-cart-item-qty text-xs font-bold text-gray-900 px-1.5 min-w-[18px] text-center tabular-nums">{{ $item['qty'] }}</span>
                                        <form method="POST" action="{{ route('cashier.cart.add', $item['id']) }}" class="js-cart-page-item-form" data-action="add" data-product-id="{{ $item['id'] }}">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="cart">
                                            <button
                                                type="submit"
                                                @disabled($item['qty'] >= $item['stock'])
                                                class="js-cart-item-add-btn w-7 h-7 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition cursor-pointer"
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

            <div class="space-y-4 lg:col-span-5 lg:col-start-8 lg:row-start-2 lg:sticky lg:top-6">
            <!-- 4. Card METODE PEMBAYARAN -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">METODE PEMBAYARAN</span>

                <div id="cart-payment-mode-grid" class="grid {{ $orderType === 'delivery' ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3' }} gap-2">
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-payment-mode-form" data-payment-mode="tunai">
                        @csrf
                        <input type="hidden" name="payment_mode" value="tunai">
                        <button type="submit"
                            class="js-payment-mode-btn w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'tunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-mode="tunai">
                            Tunai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-payment-mode-form" data-payment-mode="nontunai">
                        @csrf
                        <input type="hidden" name="payment_mode" value="nontunai">
                        <button type="submit"
                            class="js-payment-mode-btn w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'nontunai' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-mode="nontunai">
                            Non-tunai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-payment-mode-form" data-payment-mode="kasbon">
                        @csrf
                        <input type="hidden" name="payment_mode" value="kasbon">
                        <button type="submit"
                            class="js-payment-mode-btn w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'kasbon' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-mode="kasbon">
                            Kasbon
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cashier.cart.preferences') }}" class="js-payment-mode-form js-cod-mode-wrapper {{ $orderType === 'delivery' ? '' : 'hidden' }}" data-payment-mode="cod">
                        @csrf
                        <input type="hidden" name="payment_mode" value="cod">
                        <button type="submit"
                            class="js-payment-mode-btn w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $paymentMode === 'cod' ? 'bg-[#173628] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70' }}"
                            data-mode="cod">
                            COD (Kurir)
                        </button>
                    </form>
                </div>

                <div id="cart-kasbon-customer-warning" class="bg-amber-50 border border-amber-200/70 rounded-xl p-2.5 flex items-center justify-between gap-2 text-[11px] text-amber-900 {{ ($paymentMode === 'kasbon' && ! $selectedCustomer) ? '' : 'hidden' }}">
                    <span>Pilih pelanggan terdaftar agar kasbon rapi tercatat.</span>
                    <button type="button" data-open-drawer="customer-drawer" class="font-bold underline shrink-0 cursor-pointer">Pilih</button>
                </div>
            </div>

            <!-- 5. Card Ringkasan Tagihan -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Jumlah Barang</span>
                    <span id="cart-summary-item-count" class="font-bold text-gray-900">{{ $totalItemCount }} Item</span>
                </div>
                <div class="pt-2.5 border-t border-gray-100 flex items-baseline justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">TOTAL TAGIHAN</span>
                    <span id="cart-summary-total-price" class="text-xl font-black text-gray-900 tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 6. Tombol Lanjut ke Pembayaran -->
            <button
                type="button"
                data-open-drawer="payment-drawer"
                class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
            >
                <span>Lanjut ke Pembayaran</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
            </div>
            </div>
        </div>

        @include('cart.partials.customer-drawer', [
            'openCustomerDrawer' => $openCustomerDrawer,
            'customers' => $customers,
            'customerType' => $customerType,
            'cartState' => $cartState,
        ])

        @include('cart.partials.payment-drawer', [
            'customerType' => $customerType,
            'cartState' => $cartState,
            'orderType' => $orderType,
            'backendPaymentType' => $backendPaymentType,
            'backendPaymentMethod' => $backendPaymentMethod,
            'cartItems' => $cartItems,
            'totalCartPrice' => $totalCartPrice,
            'paymentMode' => $paymentMode,
            'quickCashNominals' => $quickCashNominals,
            'nonTunaiMethod' => $nonTunaiMethod,
            'customerDisplayTitle' => $customerDisplayTitle,
            'totalItemCount' => $totalItemCount,
        ])

        @include('cashier.partials.receipt-modal')
    </div>
</x-app-layout>
