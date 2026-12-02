@if(session('sale_receipt'))
    <div
        id="sale-receipt-modal"
        class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
    >
        <div
            onclick="event.stopPropagation()"
            class="bg-white rounded-3xl p-5 max-w-sm w-full shadow-2xl border border-gray-100 space-y-4 text-center"
        >
            <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-700 mx-auto flex items-center justify-center ring-8 ring-emerald-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>

            <div>
                <h3 class="text-lg font-black text-gray-900">Transaksi Berhasil!</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Nota Penjualan {{ session('sale_receipt.nota_code', '#'.session('sale_receipt.sale_id')) }} telah dicatat.
                </p>
            </div>

            <div class="bg-gray-50 rounded-2xl p-3.5 text-left text-xs space-y-2 border border-gray-100">
                <div class="flex justify-between text-gray-500">
                    <span>Pelanggan</span>
                    <span class="font-bold text-gray-800">{{ session('sale_receipt.customer_name') }}</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Total Item</span>
                    <span class="font-bold text-gray-800">{{ session('sale_receipt.total_qty') }} pcs ({{ session('sale_receipt.item_count') }} produk)</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Pembayaran</span>
                    <span class="font-bold text-[#173628]">{{ session('sale_receipt.payment_method_label', 'Tunai') }}</span>
                </div>
                <div class="flex justify-between text-gray-900 font-extrabold pt-2 border-t border-gray-200 text-sm">
                    <span>Total Belanja</span>
                    <span class="tabular-nums">Rp {{ number_format(session('sale_receipt.total_amount'), 0, ',', '.') }}</span>
                </div>
                @if (session('sale_receipt.payment_type') === 'kredit')
                    <div class="flex justify-between text-amber-800 font-bold">
                        <span>Status</span>
                        <span>Masuk Catatan Kasbon</span>
                    </div>
                    @if (session('sale_receipt.due_date'))
                        <div class="flex justify-between text-gray-600">
                            <span>Jatuh Tempo</span>
                            <span class="font-semibold">{{ session('sale_receipt.due_date') }}</span>
                        </div>
                    @endif
                @else
                    <div class="flex justify-between text-gray-600">
                        <span>Dibayar</span>
                        <span class="tabular-nums">Rp {{ number_format(session('sale_receipt.paid_amount'), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-bold">
                        <span>Kembalian</span>
                        <span class="tabular-nums">Rp {{ number_format(session('sale_receipt.change'), 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-2 pt-1">
                <button
                    type="button"
                    onclick="window.print()"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold text-xs py-2.5 rounded-xl transition cursor-pointer"
                >
                    Cetak Struk
                </button>
                <a
                    href="{{ route('cashier.index') }}"
                    class="bg-[#173628] hover:bg-[#10271c] text-white font-bold text-xs py-2.5 rounded-xl transition flex items-center justify-center"
                >
                    Transaksi Baru
                </a>
            </div>
        </div>
    </div>

    @pushOnce('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('sale-receipt-modal');
                if (modal) {
                    modal.addEventListener('click', () => modal.classList.add('hidden'));
                }
            });
        </script>
    @endPushOnce
@endif
