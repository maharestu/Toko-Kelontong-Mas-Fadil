<div x-show="selectedSale !== null" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
    <div x-show="selectedSale !== null" x-transition.opacity @click="selectedSale = null" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

    <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900" x-text="selectedSale ? 'Detail Nota ' + selectedSale.nota_code : ''"></h3>
                <p class="text-[11px] text-gray-400" x-text="selectedSale ? selectedSale.full_time : ''"></p>
            </div>
            <button type="button" @click="selectedSale = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <template x-if="selectedSale">
            <div class="p-4 overflow-y-auto no-scrollbar space-y-3">
                <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Pelanggan</span>
                        <span class="font-bold text-gray-900" x-text="selectedSale.customer_display"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Tipe Layanan</span>
                        <span class="font-semibold text-gray-800" x-text="selectedSale.order_type"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Status</span>
                        <span class="font-bold text-[#173628]" x-text="selectedSale.badge_label"></span>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rincian Barang</p>
                    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                        <template x-for="(item, idx) in selectedSale.items" :key="idx">
                            <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-900 truncate" x-text="item.name"></p>
                                    <p class="text-[11px] text-gray-400" x-text="item.qty + ' ' + item.unit + ' × Rp ' + formatRupiah(item.price)"></p>
                                </div>
                                <span class="font-bold text-gray-900 tabular-nums shrink-0" x-text="'Rp ' + formatRupiah(item.subtotal)"></span>
                            </div>
                        </template>
                        <div x-show="selectedSale.items.length === 0" class="p-3 text-center text-[11px] text-gray-400">
                            Catatan kasbon manual tanpa rincian barang katalog.
                        </div>
                    </div>
                </div>

                <div class="bg-[#173628] text-white rounded-2xl p-3.5 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-emerald-200/80 uppercase font-bold block">Total Tagihan</span>
                        <span class="text-lg font-extrabold tabular-nums" x-text="'Rp ' + formatRupiah(selectedSale.total_amount)"></span>
                    </div>
                    <template x-if="selectedSale.is_kasbon && selectedSale.remaining_debt > 0">
                        <a href="{{ route('kasbon.index', ['filter' => 'unpaid']) }}" class="bg-white text-[#173628] text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-gray-100 transition">
                            Bayar Kasbon
                        </a>
                    </template>
                    <template x-if="!selectedSale.is_kasbon || selectedSale.remaining_debt <= 0">
                        <button type="button" onclick="window.print()" class="bg-white text-[#173628] text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-gray-100 transition cursor-pointer">
                            Cetak Struk
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
