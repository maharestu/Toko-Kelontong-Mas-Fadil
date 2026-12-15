<!-- Drawer: Detail Pengiriman -->
@foreach ($deliveries as $d)
    <div id="delivery-detail-drawer-{{ $d['id'] }}" class="js-delivery-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
        <div onclick="closeDeliveryDrawer({{ $d['id'] }})" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

        <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[88vh] md:max-h-[85vh] flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-gray-900">Detail {{ $d['resi_code'] }}</h3>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $badgeColorResolver($d['filter_key']) }}">
                        {{ $d['status_label'] }}
                    </span>
                </div>
                <button type="button" onclick="closeDeliveryDrawer({{ $d['id'] }})" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div class="p-4 overflow-y-auto no-scrollbar space-y-3.5">
                <div class="bg-gray-50 rounded-2xl p-3.5 border border-gray-100 space-y-2 text-xs">
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Penerima</span>
                        <span class="font-bold text-gray-900 text-right">{{ $d['customer_name'] }}</span>
                    </div>
                    @if ($d['customer_phone'])
                        <div class="flex justify-between gap-3">
                            <span class="text-gray-500">Kontak</span>
                            <a href="tel:{{ $d['customer_phone'] }}" class="font-semibold text-[#173628] underline">{{ $d['customer_phone'] }}</a>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Alamat</span>
                        <span class="font-semibold text-gray-800 text-right">{{ $d['address'] }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Jadwal</span>
                        <span class="font-semibold text-gray-800">{{ $d['scheduled_time'] }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Pembayaran</span>
                        <span class="font-bold text-[#173628]">{{ $d['payment_status_label'] }}</span>
                    </div>
                    @if ($d['delivery_notes'])
                        <div class="flex justify-between gap-3">
                            <span class="text-gray-500 shrink-0">Catatan</span>
                            <span class="font-medium text-gray-700 text-right">{{ $d['delivery_notes'] }}</span>
                        </div>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rincian Produk</p>
                    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                        @forelse ($d['items'] as $item)
                            <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-900 truncate">{{ $item['name'] }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $item['qty'] }} {{ $item['unit'] }} &times; Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                                </div>
                                <span class="font-bold text-gray-900 tabular-nums shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="p-3 text-center text-[11px] text-gray-400">
                                Tidak ada rincian produk tercatat.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if ($d['proof_photo_url'])
                    <div class="space-y-1.5">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Foto Bukti Pengiriman</p>
                        <img src="{{ $d['proof_photo_url'] }}" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-2xl border border-gray-100">
                    </div>
                @endif

                <div class="bg-[#173628] text-white rounded-2xl p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] text-emerald-200/80 uppercase font-bold block">Total Tagihan</span>
                        <span class="text-lg font-extrabold tabular-nums">Rp {{ number_format($d['total_amount'], 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('courier.status.index', ['delivery' => $d['id']]) }}"
                        class="bg-white text-[#173628] text-xs font-bold px-3.5 py-2.5 rounded-xl hover:bg-gray-100 transition shrink-0">
                        {{ $d['is_active'] ? 'Perbarui Status' : 'Lihat Status' }}
                    </a>
                </div>
            </div>
            </div>
        </div>
    </div>
@endforeach
