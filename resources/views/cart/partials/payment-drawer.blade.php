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
    <div onclick="closeCartDrawer('payment-drawer')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

    <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Konfirmasi Pembayaran</h3>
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
                    <span class="text-[10px] font-bold text-gray-500 uppercase block">METODE PEMBAYARAN NON-TUNAI</span>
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
                        <input type="date" id="kasbon_due_date" name="due_date" value="{{ $cartState['due_date'] ?? '' }}"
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
                <span>{{ $paymentMode === 'kasbon' ? 'Catat Sebagai Kasbon' : 'Selesaikan Transaksi' }}</span>
            </button>
        </form>
    </div>
</div>
