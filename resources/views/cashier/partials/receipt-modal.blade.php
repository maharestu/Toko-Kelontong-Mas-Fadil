@php
    $receipt = session('sale_receipt');
    $hasReceipt = is_array($receipt) && ! empty($receipt);
@endphp

<div
    id="sale-receipt-modal"
    class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs {{ $hasReceipt ? '' : 'hidden' }}"
    role="dialog"
    aria-modal="true"
>
    <div
        data-receipt-printable
        class="bg-white rounded-3xl p-5 sm:p-6 max-w-sm md:max-w-md w-full shadow-2xl border border-gray-100 space-y-4 text-center"
    >
        <div>
            <h3 class="text-lg font-black text-gray-900">Transaksi Berhasil!</h3>
            <p id="receipt-nota-subtitle" class="text-xs text-gray-500 mt-0.5">
                @if ($hasReceipt)
                    Nota {{ session('sale_receipt.nota_code', '#'.session('sale_receipt.sale_id')) }} telah dicatat.
                @endif
            </p>
        </div>

        <div class="bg-gray-50 rounded-2xl p-3.5 text-left text-xs space-y-2 border border-gray-100">
            <div class="flex justify-between text-gray-500">
                <span>Pelanggan</span>
                <span id="receipt-customer-name" class="font-bold text-gray-800">{{ $receipt['customer_name'] ?? '' }}</span>
            </div>
            <div class="flex justify-between text-gray-500">
                <span>Total Item</span>
                <span id="receipt-total-qty" class="font-bold text-gray-800">{{ ($receipt['total_qty'] ?? 0) }} Item</span>
            </div>
            <div class="flex justify-between text-gray-500">
                <span>Pembayaran</span>
                <span id="receipt-payment-method" class="font-bold text-[#173628]">{{ $receipt['payment_method_label'] ?? 'Tunai' }}</span>
            </div>
            <div class="flex justify-between text-gray-900 font-extrabold pt-2 border-t border-gray-200 text-sm">
                <span>Total Belanja</span>
                <span id="receipt-total-amount" class="tabular-nums">Rp {{ number_format((float) ($receipt['total_amount'] ?? 0), 0, ',', '.') }}</span>
            </div>

            <div id="receipt-credit-rows" class="space-y-2 {{ ($receipt['payment_type'] ?? '') === 'kredit' ? '' : 'hidden' }}">
                <div class="flex justify-between text-amber-800 font-bold">
                    <span>Status</span>
                    <span>Masuk Catatan Kasbon</span>
                </div>
                <div id="receipt-due-date-row" class="flex justify-between text-gray-600 {{ ! empty($receipt['due_date']) ? '' : 'hidden' }}">
                    <span>Jatuh Tempo</span>
                    <span id="receipt-due-date" class="font-semibold">{{ $receipt['due_date'] ?? '' }}</span>
                </div>
            </div>

            <div id="receipt-cash-rows" class="space-y-2 {{ ($receipt['payment_type'] ?? '') === 'kredit' ? 'hidden' : '' }}">
                <div class="flex justify-between text-gray-600">
                    <span>Dibayar</span>
                    <span id="receipt-paid-amount" class="tabular-nums">Rp {{ number_format((float) ($receipt['paid_amount'] ?? 0), 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-emerald-700 font-bold">
                    <span>Kembalian</span>
                    <span id="receipt-change-amount" class="tabular-nums">Rp {{ number_format((float) ($receipt['change'] ?? 0), 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div data-receipt-ignore class="grid grid-cols-2 gap-2 pt-1 print:hidden">
            <button
                type="button"
                onclick="printReceipt(this)"
                class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold text-xs py-2.5 rounded-xl transition cursor-pointer"
            >
                Cetak Struk
            </button>
            <a
                href="{{ route('cashier.index') }}"
                class="js-receipt-new-tx-link bg-[#173628] hover:bg-[#10271c] text-white font-bold text-xs py-2.5 rounded-xl transition flex items-center justify-center"
            >
                Transaksi Baru
            </a>
        </div>
    </div>
</div>
