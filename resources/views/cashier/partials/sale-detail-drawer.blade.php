@props(['transactions' => []])

@foreach ($transactions as $trx)
    <div id="sale-detail-drawer-{{ $trx['id'] }}" class="js-sale-detail-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
        <div onclick="closeSaleDetailDrawer({{ $trx['id'] }})" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

        <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
            <div data-receipt-printable class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[85vh] flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Detail Nota {{ $trx['nota_code'] }}</h3>
                    <p class="text-[11px] text-gray-400">{{ $trx['full_time'] }}</p>
                </div>
                <button type="button" onclick="closeSaleDetailDrawer({{ $trx['id'] }})" data-receipt-ignore class="print:hidden w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div data-receipt-scroll class="p-4 overflow-y-auto no-scrollbar space-y-3">
                <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Pelanggan</span>
                        <span class="font-bold text-gray-900">{{ $trx['customer_display'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Tipe Layanan</span>
                        <span class="font-semibold text-gray-800">{{ $trx['order_type'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Status</span>
                        <span class="font-bold text-[#173628]">{{ $trx['badge_label'] }}</span>
                    </div>
                    @if (! empty($trx['delivery']))
                        <div class="pt-1.5 mt-1.5 border-t border-gray-200/70 space-y-1">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Resi Pengiriman</span>
                                <span class="font-bold text-gray-900">{{ $trx['delivery']['resi_code'] }} ({{ $trx['delivery']['status_label'] }})</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Kurir</span>
                                <span class="font-semibold text-gray-800">{{ $trx['delivery']['courier_name'] }}</span>
                            </div>
                            <div class="flex justify-between gap-4">
                                <span class="text-gray-500 shrink-0">Alamat</span>
                                <span class="font-medium text-gray-700 text-right">{{ $trx['delivery']['delivery_address'] }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rincian Barang</p>
                    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                        @forelse ($trx['items'] as $item)
                            <div class="p-3 flex items-center justify-between gap-2 text-xs break-inside-avoid">
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-900 truncate">{{ $item['name'] }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $item['qty'] }} {{ $item['unit'] }} &times; Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                                </div>
                                <span class="font-bold text-gray-900 tabular-nums shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="p-3 text-center text-[11px] text-gray-400">
                                Catatan kasbon manual tanpa rincian barang katalog.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div data-receipt-summary class="bg-[#173628] text-white rounded-2xl p-3.5 flex items-center justify-between">
                    <div>
                        <span data-receipt-summary-label class="text-[10px] text-emerald-200/80 uppercase font-bold block">Total Tagihan</span>
                        <span class="text-lg font-extrabold tabular-nums">Rp {{ number_format($trx['total_amount'], 0, ',', '.') }}</span>
                    </div>
                    @if ($trx['is_kasbon'] && $trx['remaining_debt'] > 0)
                        <a href="{{ route('kasbon.index', ['filter' => 'unpaid']) }}" data-receipt-ignore class="print:hidden bg-white text-[#173628] text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-gray-100 transition">
                            Bayar Kasbon
                        </a>
                    @else
                        <button type="button" onclick="printReceipt(this)" data-receipt-ignore class="print:hidden bg-white text-[#173628] text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-gray-100 transition cursor-pointer">
                            Cetak Struk
                        </button>
                    @endif
                </div>
            </div>
            </div>
        </div>
    </div>
@endforeach
