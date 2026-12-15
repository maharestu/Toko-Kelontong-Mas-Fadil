@props([
    'customerType' => 'umum',
    'cartState' => [],
    'orderType' => 'direct',
    'backendPaymentType' => 'langsung',
    'backendPaymentMethod' => 'cash',
    'cartItems' => [],
    'totalCartPrice' => 0,
    'paymentMode' => 'tunai',
    'quickCashNominals' => [5000, 10000, 20000, 50000, 100000],
    'nonTunaiMethod' => 'qris',
    'customerDisplayTitle' => 'Pelanggan Umum',
    'totalItemCount' => 0,
])

<!-- Drawer: Konfirmasi & Pembayaran -->
<div id="payment-drawer" class="fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
    <div data-close-drawer="payment-drawer" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

    <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
        <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[90vh] md:max-h-[86vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Konfirmasi Pembayaran</h3>
            </div>
            <button type="button" data-close-drawer="payment-drawer" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <form id="payment-drawer-form" action="{{ route('cashier.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" value="cart">
            <input type="hidden" id="checkout-customer-type" name="customer_type" value="{{ $customerType }}">
            <input type="hidden" id="checkout-customer-id" name="customer_id" value="{{ $cartState['customer_id'] ?? '' }}">
            <input type="hidden" id="checkout-customer-name" name="customer_name" value="{{ $cartState['customer_name'] ?? '' }}">
            <input type="hidden" id="checkout-order-type" name="order_type" value="{{ $orderType }}">
            <input type="hidden" id="checkout-delivery-address" name="delivery_address" value="{{ $cartState['delivery_address'] ?? '' }}">
            <input type="hidden" id="checkout-courier-id" name="courier_id" value="{{ $cartState['courier_id'] ?? '' }}">
            <input type="hidden" id="checkout-is-cod" name="is_cod" value="{{ $paymentMode === 'cod' ? '1' : '0' }}">
            <input type="hidden" id="checkout-payment-type" name="payment_type" value="{{ $backendPaymentType }}">
            <input type="hidden" id="checkout-payment-method" name="payment_method" value="{{ $backendPaymentMethod }}">

            <div id="payment-drawer-items-inputs">
                @foreach ($cartItems as $item)
                    <input type="hidden" name="items[{{ $item['id'] }}][product_id]" value="{{ $item['id'] }}">
                    <input type="hidden" name="items[{{ $item['id'] }}][quantity]" value="{{ $item['qty'] }}">
                @endforeach
            </div>

            <!-- Total Banner -->
            <div class="bg-[#173628] text-white rounded-2xl p-4 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-emerald-200/80 uppercase tracking-wider block">Total Tagihan</span>
                    <span id="payment-drawer-total-label" class="text-2xl font-black tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</span>
                </div>
                <span id="payment-drawer-mode-badge" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10 border border-white/15">
                    {{ $paymentMode === 'tunai' ? 'TUNAI' : ($paymentMode === 'nontunai' ? 'NON-TUNAI' : ($paymentMode === 'cod' ? 'COD' : 'KASBON')) }}
                </span>
            </div>

            <!-- Panel TUNAI -->
            <div id="payment-panel-tunai" class="bg-gray-50 p-3.5 rounded-2xl border border-gray-100 space-y-3 {{ $paymentMode === 'tunai' ? '' : 'hidden' }}">
                <div>
                    <label for="paid_amount_input" class="text-[10px] font-bold text-gray-500 uppercase">UANG YANG DITERIMA (RP)</label>
                    <input
                        type="number"
                        id="paid_amount_input"
                        name="paid_amount"
                        value="{{ (int) $totalCartPrice }}"
                        min="0"
                        @disabled($paymentMode !== 'tunai')
                        class="w-full bg-white border border-gray-200 text-gray-900 text-base font-black rounded-xl px-3.5 py-2.5 mt-1 focus:outline-none focus:border-[#173628] tabular-nums"
                    >
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" id="payment-uang-pas-btn"
                        class="text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer">
                        Uang Pas
                    </button>
                    @foreach ($quickCashNominals as $nom)
                        <button type="button" data-quick-nominal="{{ $nom }}"
                            class="js-quick-cash-btn text-[10px] font-bold bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 cursor-pointer {{ $nom >= $totalCartPrice ? '' : 'hidden' }}">
                            Rp {{ number_format($nom, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-gray-200/70 text-xs">
                    <span class="text-gray-500 font-semibold">Kembalian</span>
                    <span id="change-amount-label" class="font-black text-base tabular-nums text-emerald-700">Rp 0</span>
                </div>
            </div>

            <!-- Panel NON-TUNAI -->
            <div id="payment-panel-nontunai" class="space-y-2.5 {{ $paymentMode === 'nontunai' ? '' : 'hidden' }}">
                <span class="text-[10px] font-bold text-gray-500 uppercase block">METODE PEMBAYARAN NON-TUNAI</span>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-nontunai-method="qris"
                        class="js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer {{ $nonTunaiMethod === 'qris' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                        QRIS
                    </button>
                    <button type="button" data-nontunai-method="transfer"
                        class="js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer {{ $nonTunaiMethod === 'transfer' ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200' }}">
                        Transfer Bank
                    </button>
                </div>
            </div>

            <!-- Panel COD -->
            <div id="payment-panel-cod" class="bg-sky-50/70 p-3.5 rounded-2xl border border-sky-200/80 space-y-2 {{ $paymentMode === 'cod' ? '' : 'hidden' }}">
                <p class="text-xs font-bold text-sky-950">Bayar di Tempat (COD via Kurir)</p>
                <p class="text-[11px] text-sky-800 leading-relaxed">
                    Tagihan akan dibawa kurir dan ditagih tunai kepada penerima saat pesanan selesai diantar.
                </p>
            </div>

            <!-- Panel KASBON -->
            <div id="payment-panel-kasbon" class="bg-amber-50/70 p-3.5 rounded-2xl border border-amber-200/80 space-y-3 {{ $paymentMode === 'kasbon' ? '' : 'hidden' }}">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-amber-900 font-medium">Atas Nama</span>
                    <span id="payment-kasbon-customer-name" class="font-bold text-amber-950">{{ $customerDisplayTitle }}</span>
                </div>

                <div class="space-y-1.5">
                    <label for="kasbon_due_date" class="text-[10px] font-bold text-amber-900 uppercase block">Jatuh Tempo Kasbon</label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" data-due-days="7" class="js-kasbon-due-btn text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">7 Hari</button>
                        <button type="button" data-due-days="14" class="js-kasbon-due-btn text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">14 Hari</button>
                        <button type="button" data-due-days="30" class="js-kasbon-due-btn text-[10px] font-bold px-2.5 py-1 rounded-lg bg-white border border-amber-200 text-amber-900 cursor-pointer">30 Hari</button>
                    </div>
                    <input type="date" id="kasbon_due_date" name="due_date" value="{{ $cartState['due_date'] ?? '' }}"
                        @disabled($paymentMode !== 'kasbon')
                        class="w-full bg-white border border-amber-200 text-gray-900 text-xs rounded-xl px-3 py-2 focus:outline-none focus:border-amber-600">
                </div>
            </div>

            <button
                type="submit"
                id="checkout-submit-btn"
                @disabled($totalItemCount === 0)
                class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer"
            >
                <span id="checkout-submit-btn-label">{{ $paymentMode === 'kasbon' ? 'Catat Sebagai Kasbon' : ($paymentMode === 'cod' ? 'Buat Pesanan COD' : 'Selesaikan Transaksi') }}</span>
            </button>
        </form>
        </div>
    </div>
</div>
