<x-app-layout :title="'Status Pengiriman - '.config('app.name')" active="status">
    @if ($receipt)
        <!-- Tampilan Konfirmasi: Status Diperbarui -->
        @php
            $receiptBadgeClasses = match ($receipt['status_value']) {
                'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                'dibatalkan' => 'bg-rose-50 text-rose-700 border-rose-100',
                'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                default => 'bg-gray-100 text-gray-700 border-gray-200',
            };
        @endphp

        <div class="p-4 sm:p-5 space-y-4">
            <!-- Header -->
            <div class="flex items-center justify-between gap-3 pt-0.5">
                <div class="flex items-center gap-2 min-w-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <path d="m9 14 2 2 4-4"/>
                    </svg>
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight text-gray-900 truncate">Status Diperbarui</h1>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-gray-100 border border-gray-200/70 text-[11px] font-bold text-gray-700 shrink-0">
                    {{ $receipt['resi_code'] }}
                </span>
            </div>

            <!-- Hero Status Confirmation Card -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-4">
                <div class="w-12 h-12 rounded-2xl {{ $receipt['status_value'] === 'dibatalkan' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-[#173628]' }} flex items-center justify-center mx-auto">
                    @if ($receipt['status_value'] === 'dibatalkan')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    @endif
                </div>

                <h2 class="text-lg sm:text-xl font-extrabold text-[#173628]">{{ $receipt['headline'] }}</h2>

                @if ($receipt['cash_received'] > 0)
                    <div class="bg-gray-50 rounded-2xl px-4 py-3 border border-gray-100 flex items-center justify-between text-xs">
                        <span class="text-gray-500 font-medium">Tunai Diterima</span>
                        <span class="text-base sm:text-lg font-extrabold text-gray-900 tabular-nums">
                            Rp {{ number_format($receipt['cash_received'], 0, ',', '.') }}
                        </span>
                    </div>
                @else
                    <div class="bg-gray-50 rounded-2xl px-4 py-3 border border-gray-100 flex items-center justify-between text-xs">
                        <span class="text-gray-500 font-medium">Status Pembayaran</span>
                        <span class="font-bold text-gray-900">{{ $receipt['payment_status_label'] }}</span>
                    </div>
                @endif
            </div>

            <!-- Informasi Pengiriman -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs sm:text-sm font-bold text-gray-900">Informasi Pengiriman</h3>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border {{ $receiptBadgeClasses }}">
                        {{ $receipt['status_label'] }}
                    </span>
                </div>

                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-400">Waktu</span>
                        <span class="font-medium text-gray-900 text-right">{{ $receipt['time_label'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-400">Kurir</span>
                        <span class="font-medium text-gray-900 text-right">{{ $receipt['courier_name'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-400">Penerima</span>
                        <span class="font-medium text-gray-900 text-right">{{ $receipt['recipient_name'] }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-gray-400 shrink-0">Alamat</span>
                        <span class="font-medium text-gray-900 text-right">{{ $receipt['address'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-400">Bukti</span>
                        <span class="font-medium text-gray-900 text-right">
                            {{ $receipt['has_photo'] ? '1 foto terlampir' : 'Tanpa foto bukti' }}
                        </span>
                    </div>
                    @if (! empty($receipt['notes']))
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-gray-400 shrink-0">Catatan</span>
                            <span class="font-medium text-gray-700 text-right">{{ $receipt['notes'] }}</span>
                        </div>
                    @endif
                </div>

                @if (! empty($receipt['photo_url']))
                    <div class="pt-2 border-t border-gray-50">
                        <img src="{{ $receipt['photo_url'] }}" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-xl border border-gray-100">
                    </div>
                @endif
            </div>

            <!-- Ringkasan Setoran Hari Ini -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                <h3 class="text-xs sm:text-sm font-bold text-gray-900">Ringkasan Setoran Hari Ini</h3>

                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Tunai terkumpul</span>
                    <span class="font-bold text-gray-900 tabular-nums">Rp {{ number_format($todayCashCollected, 0, ',', '.') }}</span>
                </div>

                <div class="bg-gray-50 rounded-2xl px-3.5 py-3 border border-gray-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs font-semibold text-gray-800">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                        </svg>
                        <span>Setor ke kasir</span>
                    </div>
                    <span class="text-base font-extrabold text-gray-900 tabular-nums">
                        Rp {{ number_format($todayCashPendingDeposit, 0, ',', '.') }}
                    </span>
                </div>

                @if ($todayCashPendingDeposit > 0)
                    <form method="POST" action="{{ route('courier.cash.deposit') }}">
                        @csrf
                        <button type="submit"
                            class="w-full py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#173628] border border-emerald-200/70 text-xs font-bold transition cursor-pointer">
                            Konfirmasi Sudah Setor ke Kasir
                        </button>
                    </form>
                @endif
            </div>

            <!-- Tombol Kembali -->
            <div class="space-y-2 pt-1">
                <a href="{{ route('courier.deliveries.index') }}"
                    class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                        <path d="M15 18H9"/>
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                        <circle cx="17" cy="18" r="2"/>
                        <circle cx="7" cy="18" r="2"/>
                    </svg>
                    <span>Kembali ke Daftar Pengiriman</span>
                </a>
                <a href="{{ route('courier.status.index') }}"
                    class="w-full py-2.5 text-center block text-xs font-semibold text-gray-500 hover:text-gray-900 transition">
                    Perbarui Pengiriman Lainnya
                </a>
            </div>
        </div>
    @else
        <!-- Tampilan Form: Perbarui Status -->
        @php
            $defaultAction = 'terkirim';
            if ($selectedDelivery) {
                $defaultAction = match (true) {
                    $selectedDelivery['status_value'] === 'menunggu' => 'diantar',
                    $selectedDelivery['status_value'] === 'diantar' && ! $selectedDelivery['is_arrived'] => 'terkirim',
                    default => 'terkirim',
                };
            }
            $initialAction = old('action', $defaultAction);
            $initialHeading = match ($initialAction) {
                'gagal' => 'Keterangan Gagal Kirim',
                'terkirim' => 'Bukti Pengiriman',
                default => 'Catatan Pengiriman',
            };
        @endphp

        <div class="p-4 sm:p-5 space-y-4">

            <!-- Header -->
            <div class="flex items-center justify-between gap-3 pt-0.5">
                <div class="flex items-center gap-2 min-w-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <path d="m9 14 2 2 4-4"/>
                    </svg>
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight text-gray-900 truncate">Perbarui Status</h1>
                </div>

                @if ($selectedDelivery)
                    <span class="px-2.5 py-1 rounded-xl bg-gray-100 border border-gray-200/70 text-[11px] font-bold text-gray-700 shrink-0">
                        {{ $selectedDelivery['resi_code'] }}
                    </span>
                @endif
            </div>

            @if (! $selectedDelivery)
                <div class="bg-white rounded-2xl p-8 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                            <path d="M15 18H9"/>
                            <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                            <circle cx="17" cy="18" r="2"/>
                            <circle cx="7" cy="18" r="2"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">Belum Ada Pengiriman Ditugaskan</h2>
                        <p class="text-xs text-gray-400 mt-1">Buka daftar pengiriman untuk melihat atau mengambil tugas baru.</p>
                    </div>
                    <a href="{{ route('courier.deliveries.index') }}"
                        class="inline-flex items-center justify-center bg-[#173628] hover:bg-[#10271c] text-white text-xs font-bold px-5 py-3 rounded-xl transition">
                        Buka Daftar Pengiriman
                    </a>
                </div>
            @else
                @php
                    $selectedBadgeClasses = match ($selectedDelivery['filter_key']) {
                        'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                        'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        'gagal' => 'bg-rose-50 text-rose-700 border-rose-100',
                        default => 'bg-gray-100 text-gray-700 border-gray-200',
                    };
                @endphp

                <!-- 1. Card Penerima Terpilih + Tombol Ganti -->
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-gray-100 text-[#173628] flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                                <path d="M15 18H9"/>
                                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                                <circle cx="17" cy="18" r="2"/>
                                <circle cx="7" cy="18" r="2"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-900 truncate">{{ $selectedDelivery['customer_name'] }}</h2>
                            <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $selectedDelivery['address'] }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border {{ $selectedBadgeClasses }}">
                            {{ $selectedDelivery['status_label'] }}
                        </span>
                        <button type="button" onclick="openSwitchDeliveryModal()"
                            class="text-xs font-bold text-[#173628] hover:underline cursor-pointer">
                            Ganti
                        </button>
                    </div>
                </div>

                <!-- 2. Timeline Stepper (4 Langkah) -->
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)]">
                    <div class="relative grid grid-cols-4 gap-1">
                        <div class="absolute top-3.5 left-[12.5%] right-[12.5%] h-0.5 bg-gray-200 z-0"></div>

                        @foreach ($selectedDelivery['steps'] as $step)
                            <div class="relative z-10 flex flex-col items-center text-center gap-1.5">
                                @if ($step['current'])
                                    <div class="w-7 h-7 rounded-full bg-white border-2 border-[#173628] flex items-center justify-center">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#173628]"></span>
                                    </div>
                                @elseif ($step['done'])
                                    <div class="w-7 h-7 rounded-full {{ ($selectedDelivery['status_value'] === 'dibatalkan' && $loop->last) ? 'bg-rose-600' : 'bg-[#173628]' }} text-white flex items-center justify-center">
                                        @if ($selectedDelivery['status_value'] === 'dibatalkan' && $loop->last)
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        @endif
                                    </div>
                                @else
                                    <div class="w-7 h-7 rounded-full bg-gray-100 border border-gray-200"></div>
                                @endif

                                <div>
                                    <p class="text-[10px] leading-tight {{ ($step['done'] || $step['current']) ? 'font-bold text-gray-900' : 'font-medium text-gray-400' }}">
                                        {{ $step['label'] }}
                                    </p>
                                    <p class="text-[9px] text-gray-400 tabular-nums mt-0.5">{{ $step['time'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($selectedDelivery['is_active'])
                    <form method="POST" action="{{ route('courier.status.update', $selectedDelivery['id']) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <!-- 3. Pilih Status Baru -->
                        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-2.5">
                            <h3 class="text-xs sm:text-sm font-bold text-gray-900">Pilih Status Baru</h3>

                            @if ($selectedDelivery['status_value'] === 'menunggu')
                                <label class="js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer {{ $initialAction === 'diantar' ? 'border-[#173628] bg-emerald-50/40 ring-1 ring-[#173628]' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70' }}">
                                    <input type="radio" name="action" value="diantar" class="sr-only js-action-radio" @checked($initialAction === 'diantar')>
                                    <span class="js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $initialAction === 'diantar' ? 'border-[#173628] bg-[#173628]' : 'border-gray-300 bg-white' }}">
                                        <span class="js-action-dot w-2 h-2 rounded-full bg-white {{ $initialAction === 'diantar' ? '' : 'hidden' }}"></span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-gray-900">Dalam Perjalanan</p>
                                        <p class="text-[11px] text-gray-500">Paket diambil kurir &amp; mulai diantar ke alamat</p>
                                    </div>
                                </label>
                            @endif

                            @if (! $selectedDelivery['is_arrived'])
                                <label class="js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer {{ $initialAction === 'tiba_di_lokasi' ? 'border-[#173628] bg-emerald-50/40 ring-1 ring-[#173628]' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70' }}">
                                    <input type="radio" name="action" value="tiba_di_lokasi" class="sr-only js-action-radio" @checked($initialAction === 'tiba_di_lokasi')>
                                    <span class="js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $initialAction === 'tiba_di_lokasi' ? 'border-[#173628] bg-[#173628]' : 'border-gray-300 bg-white' }}">
                                        <span class="js-action-dot w-2 h-2 rounded-full bg-white {{ $initialAction === 'tiba_di_lokasi' ? '' : 'hidden' }}"></span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-gray-900">Tiba di Lokasi</p>
                                        <p class="text-[11px] text-gray-500">Kurir sudah sampai di alamat</p>
                                    </div>
                                </label>
                            @endif

                            <label class="js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer {{ $initialAction === 'terkirim' ? 'border-[#173628] bg-emerald-50/40 ring-1 ring-[#173628]' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70' }}">
                                <input type="radio" name="action" value="terkirim" class="sr-only js-action-radio" @checked($initialAction === 'terkirim')>
                                <span class="js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $initialAction === 'terkirim' ? 'border-[#173628] bg-[#173628]' : 'border-gray-300 bg-white' }}">
                                    <span class="js-action-dot w-2 h-2 rounded-full bg-white {{ $initialAction === 'terkirim' ? '' : 'hidden' }}"></span>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-gray-900">Terkirim</p>
                                    <p class="text-[11px] text-gray-500">Paket sudah diterima pelanggan</p>
                                </div>
                            </label>

                            <label class="js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer {{ $initialAction === 'gagal' ? 'border-rose-500 bg-rose-50/40 ring-1 ring-rose-500' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70' }}" data-danger="1">
                                <input type="radio" name="action" value="gagal" class="sr-only js-action-radio" @checked($initialAction === 'gagal')>
                                <span class="js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $initialAction === 'gagal' ? 'border-rose-600 bg-rose-600' : 'border-gray-300 bg-white' }}">
                                    <span class="js-action-dot w-2 h-2 rounded-full bg-white {{ $initialAction === 'gagal' ? '' : 'hidden' }}"></span>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-gray-900">Gagal Dikirim</p>
                                    <p class="text-[11px] text-gray-500">Penerima tidak ada / alamat tidak ditemukan</p>
                                </div>
                            </label>
                        </div>

                        <!-- 4. Bukti Pengiriman / Catatan -->
                        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
                            <h3 id="status-section-heading" class="text-xs sm:text-sm font-bold text-gray-900">{{ $initialHeading }}</h3>

                            <!-- Form Khusus Terkirim -->
                            <div id="panel-terkirim" class="space-y-3.5 {{ $initialAction === 'terkirim' ? '' : 'hidden' }}">
                                <div>
                                    <label for="recipient_name" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        DITERIMA OLEH
                                    </label>
                                    <input type="text" id="recipient_name" name="recipient_name"
                                        value="{{ old('recipient_name', $selectedDelivery['recipient_name']) }}"
                                        placeholder="Nama penerima paket..."
                                        class="w-full bg-gray-50 border border-gray-200/80 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628]">
                                </div>

                                <div>
                                    <label for="proof_photo" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        FOTO BUKTI
                                    </label>
                                    <label for="proof_photo"
                                        class="w-full bg-gray-50 hover:bg-gray-100/70 border border-gray-200/80 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 cursor-pointer transition">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                                                <circle cx="12" cy="13" r="3"/>
                                            </svg>
                                            <span id="proof-photo-label" class="text-xs font-medium text-gray-700 truncate"
                                                data-default="Pilih / ambil foto bukti ({{ $selectedDelivery['resi_filename'] }})">
                                                Pilih / ambil foto bukti ({{ $selectedDelivery['resi_filename'] }})
                                            </span>
                                        </div>
                                        <span id="proof-badge-attached"
                                            class="hidden px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0">
                                            TERLAMPIR
                                        </span>
                                        <span id="proof-badge-upload"
                                            class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-white text-gray-600 border border-gray-200 shrink-0">
                                            UNGGAH
                                        </span>
                                    </label>
                                    <input type="file" id="proof_photo" name="proof_photo" accept="image/*" class="sr-only">
                                </div>

                                @if ($selectedDelivery['requires_cash_collection'])
                                    <label class="flex items-center gap-2.5 pt-1 cursor-pointer select-none">
                                        <input type="checkbox" name="cash_collected" value="1"
                                            {{ old('cash_collected', true) ? 'checked' : '' }}
                                            class="w-4 h-4 rounded border-gray-300 text-[#173628] focus:ring-[#173628]/20">
                                        <span class="text-xs font-bold text-gray-900">
                                            Tunai Rp {{ number_format($selectedDelivery['total_amount'], 0, ',', '.') }} sudah saya terima
                                        </span>
                                    </label>
                                @elseif ($selectedDelivery['is_credit'])
                                    <div class="bg-amber-50/70 border border-amber-200/70 rounded-xl px-3 py-2 text-[11px] font-medium text-amber-900">
                                        Transaksi dicatat sebagai <span class="font-bold">Kasbon</span> (tidak ada penagihan tunai saat antar).
                                    </div>
                                @else
                                    <div class="bg-emerald-50/70 border border-emerald-200/70 rounded-xl px-3 py-2 text-[11px] font-medium text-emerald-800">
                                        Pembayaran transaksi ini sudah <span class="font-bold">Lunas</span> di kasir.
                                    </div>
                                @endif
                            </div>

                            <!-- Form Khusus Gagal -->
                            <div id="panel-gagal" class="space-y-3 {{ $initialAction === 'gagal' ? '' : 'hidden' }}">
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" onclick="setFailNote('Penerima tidak ada di rumah')" class="text-[10px] font-semibold px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">Penerima tidak ada</button>
                                    <button type="button" onclick="setFailNote('Alamat tidak ditemukan')" class="text-[10px] font-semibold px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">Alamat tidak ditemukan</button>
                                    <button type="button" onclick="setFailNote('Pelanggan meminta batal')" class="text-[10px] font-semibold px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">Dibatalkan pelanggan</button>
                                </div>
                                <div>
                                    <label for="gagal_notes" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        ALASAN GAGAL KIRIM
                                    </label>
                                    <textarea id="gagal_notes" rows="2"
                                        @if ($initialAction === 'gagal') name="delivery_notes" @endif
                                        placeholder="Jelaskan kendala pengiriman..."
                                        class="w-full bg-gray-50 border border-gray-200/80 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628]">{{ old('delivery_notes', '') }}</textarea>
                                </div>
                            </div>

                            <!-- Form Khusus Dalam Perjalanan / Tiba di Lokasi -->
                            <div id="panel-transit" class="space-y-2 {{ in_array($initialAction, ['diantar', 'tiba_di_lokasi'], true) ? '' : 'hidden' }}">
                                <label for="transit_notes" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                    CATATAN PERJALANAN (OPSIONAL)
                                </label>
                                <input type="text" id="transit_notes"
                                    value="{{ old('delivery_notes', '') }}"
                                    @if (in_array($initialAction, ['diantar', 'tiba_di_lokasi'], true)) name="delivery_notes" @endif
                                    placeholder="Contoh: Menuju Jl. Mawar, estimasi 10 menit"
                                    class="w-full bg-gray-50 border border-gray-200/80 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628]">
                            </div>
                        </div>

                        <!-- 5. Tombol Simpan Status -->
                        <button type="submit"
                            class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Simpan Status</span>
                        </button>
                    </form>
                @else
                    <!-- Info jika status pengiriman sudah selesai/gagal -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs sm:text-sm font-bold text-gray-900">Ringkasan Status Akhir</h3>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $selectedBadgeClasses }}">
                                {{ $selectedDelivery['status_label'] }}
                            </span>
                        </div>
                        <div class="space-y-1.5 text-xs text-gray-600">
                            <p>Penerima: <span class="font-bold text-gray-900">{{ $selectedDelivery['recipient_name'] }}</span></p>
                            @if ($selectedDelivery['delivery_notes'])
                                <p>Catatan: <span class="font-medium text-gray-800">{{ $selectedDelivery['delivery_notes'] }}</span></p>
                            @endif
                        </div>
                        @if ($selectedDelivery['proof_photo_url'])
                            <img src="{{ $selectedDelivery['proof_photo_url'] }}" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-xl border border-gray-100">
                        @endif
                        <button type="button" onclick="openSwitchDeliveryModal()"
                            class="w-full bg-[#173628] hover:bg-[#10271c] text-white font-bold text-xs py-3 rounded-xl transition cursor-pointer">
                            Pilih Pengiriman Lainnya
                        </button>
                    </div>
                @endif
            @endif

            <!-- Drawer: Ganti Pengiriman -->
            <div id="switch-delivery-modal" class="fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
                <div onclick="closeSwitchDeliveryModal()" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

                <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[82vh] flex flex-col overflow-hidden">
                    <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Pilih Pengiriman</h3>
                            <p class="text-[11px] text-gray-400">Pilih resi pengiriman yang ingin diperbarui</p>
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

        @push('scripts')
            <script>
                function openSwitchDeliveryModal() {
                    const modal = document.getElementById('switch-delivery-modal');
                    if (modal) modal.classList.remove('hidden');
                }

                function closeSwitchDeliveryModal() {
                    const modal = document.getElementById('switch-delivery-modal');
                    if (modal) modal.classList.add('hidden');
                }

                function setFailNote(text) {
                    const textarea = document.getElementById('gagal_notes');
                    if (textarea) textarea.value = text;
                }

                function syncStatusActionPanels(action) {
                    const heading = document.getElementById('status-section-heading');
                    const panelTerkirim = document.getElementById('panel-terkirim');
                    const panelGagal = document.getElementById('panel-gagal');
                    const panelTransit = document.getElementById('panel-transit');
                    const gagalNotes = document.getElementById('gagal_notes');
                    const transitNotes = document.getElementById('transit_notes');

                    if (heading) {
                        heading.textContent = action === 'gagal'
                            ? 'Keterangan Gagal Kirim'
                            : (action === 'terkirim' ? 'Bukti Pengiriman' : 'Catatan Pengiriman');
                    }

                    if (panelTerkirim) panelTerkirim.classList.toggle('hidden', action !== 'terkirim');
                    if (panelGagal) panelGagal.classList.toggle('hidden', action !== 'gagal');
                    if (panelTransit) panelTransit.classList.toggle('hidden', action !== 'diantar' && action !== 'tiba_di_lokasi');

                    if (gagalNotes) {
                        if (action === 'gagal') {
                            gagalNotes.setAttribute('name', 'delivery_notes');
                        } else {
                            gagalNotes.removeAttribute('name');
                        }
                    }

                    if (transitNotes) {
                        if (action === 'diantar' || action === 'tiba_di_lokasi') {
                            transitNotes.setAttribute('name', 'delivery_notes');
                        } else {
                            transitNotes.removeAttribute('name');
                        }
                    }

                    document.querySelectorAll('.js-action-label').forEach((label) => {
                        const radio = label.querySelector('.js-action-radio');
                        const circle = label.querySelector('.js-action-circle');
                        const dot = label.querySelector('.js-action-dot');
                        const isDanger = label.dataset.danger === '1';
                        const isChecked = radio ? radio.checked : false;

                        if (isDanger) {
                            label.className = 'js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer ' + (
                                isChecked ? 'border-rose-500 bg-rose-50/40 ring-1 ring-rose-500' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70'
                            );
                            if (circle) {
                                circle.className = 'js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 ' + (
                                    isChecked ? 'border-rose-600 bg-rose-600' : 'border-gray-300 bg-white'
                                );
                            }
                        } else {
                            label.className = 'js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer ' + (
                                isChecked ? 'border-[#173628] bg-emerald-50/40 ring-1 ring-[#173628]' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70'
                            );
                            if (circle) {
                                circle.className = 'js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 ' + (
                                    isChecked ? 'border-[#173628] bg-[#173628]' : 'border-gray-300 bg-white'
                                );
                            }
                        }

                        if (dot) {
                            dot.classList.toggle('hidden', !isChecked);
                        }
                    });
                }

                document.addEventListener('DOMContentLoaded', () => {
                    document.querySelectorAll('.js-action-radio').forEach((radio) => {
                        radio.addEventListener('change', () => syncStatusActionPanels(radio.value));
                    });

                    const proofInput = document.getElementById('proof_photo');
                    if (proofInput) {
                        proofInput.addEventListener('change', (event) => {
                            const file = event.target.files && event.target.files[0];
                            const label = document.getElementById('proof-photo-label');
                            const attached = document.getElementById('proof-badge-attached');
                            const upload = document.getElementById('proof-badge-upload');

                            if (label) {
                                label.textContent = file ? file.name : (label.dataset.default || '');
                            }
                            if (attached) attached.classList.toggle('hidden', !file);
                            if (upload) upload.classList.toggle('hidden', Boolean(file));
                        });
                    }

                    const switchSearch = document.getElementById('switch-delivery-search');
                    if (switchSearch) {
                        switchSearch.addEventListener('input', () => {
                            const q = switchSearch.value.toLowerCase().trim();
                            let visibleCount = 0;
                            document.querySelectorAll('.js-switch-delivery-item').forEach((item) => {
                                const hay = item.dataset.search || '';
                                const match = !q || hay.includes(q);
                                item.classList.toggle('hidden', !match);
                                if (match) visibleCount++;
                            });
                            const emptyEl = document.getElementById('switch-delivery-empty');
                            if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
                        });
                    }

                    document.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape') {
                            closeSwitchDeliveryModal();
                        }
                    });
                });
            </script>
        @endpush
    @endif
</x-app-layout>
