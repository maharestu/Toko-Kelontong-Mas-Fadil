<!-- Drawer: Ganti Pengiriman -->
<div id="switch-delivery-modal" class="fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
    <div onclick="closeSwitchDeliveryModal()" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

    <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
        <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[82vh] md:max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Pilih Pengiriman</h3>
            </div>
            <button type="button" onclick="closeSwitchDeliveryModal()" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="p-4 space-y-3 overflow-y-auto no-scrollbar">
            <input type="text" id="switch-delivery-search" placeholder="Cari resi atau nama penerima..."
                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]">

            <div class="space-y-2">
                @foreach ($allDeliveries as $d)
                    @php
                        $itemBadgeClasses = match ($d['filter_key']) {
                            'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                            'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                            'gagal' => 'bg-rose-50 text-rose-700 border-rose-100',
                            default => 'bg-gray-100 text-gray-700 border-gray-200',
                        };
                    @endphp
                    <a href="{{ route('courier.status.index', ['delivery' => $d['id']]) }}"
                        class="js-switch-delivery-item block p-3.5 rounded-2xl border border-gray-100 hover:border-[#173628]/40 hover:bg-emerald-50/20 transition"
                        data-search="{{ mb_strtolower($d['resi_code'].' '.$d['customer_name'].' '.$d['address']) }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#173628]">{{ $d['resi_code'] }} &bull; {{ $d['customer_name'] }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $itemBadgeClasses }}">
                                {{ $d['status_label'] }}
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500 truncate mt-1">{{ $d['address'] }}</p>
                    </a>
                @endforeach
                <div id="switch-delivery-empty" class="py-6 text-center text-xs text-gray-400 {{ count($allDeliveries) === 0 ? '' : 'hidden' }}">
                    Tidak ada pengiriman ditemukan.
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
