<x-app-layout :title="'Home Kurir - '.config('app.name')" active="home">
    @php
        $hasAlerts = ($disiapkanCount + $diantarCount + $unassignedCount) > 0 || $todayCashPendingDeposit > 0;
    @endphp

    <div class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Profil & Toko -->
        <div class="flex items-center justify-between pt-1 relative">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#14281f] text-white flex items-center justify-center font-bold text-sm tracking-wider shadow-sm shrink-0">
                    MA
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h2 class="text-sm font-bold text-gray-900 leading-tight truncate">{{ config('app.name') }}</h2>
                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider shrink-0">
                            BERTUGAS
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 font-normal truncate">Kurir &bull; {{ $user->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <!-- Tombol Notifikasi -->
                <button type="button"
                    onclick="toggleCourierHeaderPopover('courier-notifications-popover', 'courier-account-menu')"
                    aria-label="Notifikasi"
                    class="relative w-8 h-8 rounded-full bg-white border border-gray-100 shadow-xs flex items-center justify-center text-gray-700 hover:bg-gray-50 transition focus:outline-none cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    @if ($hasAlerts)
                        <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-rose-500 ring-2 ring-white"></span>
                    @endif
                </button>

                <!-- User Avatar & Menu Akun -->
                <button type="button"
                    onclick="toggleCourierHeaderPopover('courier-account-menu', 'courier-notifications-popover')"
                    aria-label="Menu Akun"
                    class="w-8 h-8 rounded-full bg-[#173628] text-white flex items-center justify-center text-xs font-semibold shadow-sm hover:bg-[#10271c] transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </button>
            </div>

            <!-- Popover Notifikasi -->
            <div id="courier-notifications-popover"
                class="js-courier-popover hidden absolute right-0 top-12 w-72 bg-white rounded-2xl border border-gray-100 shadow-xl p-3.5 z-30 space-y-2.5">
                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                    <span class="text-xs font-bold text-gray-900">Info Pengiriman</span>
                    <button type="button" onclick="closeCourierHeaderPopovers()" class="text-[11px] text-gray-400 hover:text-gray-600 cursor-pointer">Tutup</button>
                </div>

                @if ($unassignedCount > 0)
                    <a href="{{ route('courier.deliveries.index') }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-emerald-50/70 border border-emerald-100 hover:bg-emerald-50 transition">
                        <span class="w-2 h-2 rounded-full bg-emerald-600 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-emerald-900">{{ $unassignedCount }} Order Pengiriman Baru</p>
                            <p class="text-emerald-700 mt-0.5">Tap untuk ambil tugas pengiriman dari kasir.</p>
                        </div>
                    </a>
                @endif

                @if ($diantarCount > 0)
                    <a href="{{ route('courier.deliveries.index', ['status' => 'diantar']) }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-amber-50/80 border border-amber-100 hover:bg-amber-50 transition">
                        <span class="w-2 h-2 rounded-full bg-amber-500 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-amber-900">{{ $diantarCount }} Paket Sedang Diantar</p>
                            <p class="text-amber-700 mt-0.5">Perbarui status saat paket diterima pelanggan.</p>
                        </div>
                    </a>
                @endif

                @if ($disiapkanCount > 0)
                    <a href="{{ route('courier.deliveries.index', ['status' => 'disiapkan']) }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition">
                        <span class="w-2 h-2 rounded-full bg-gray-500 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-gray-800">{{ $disiapkanCount }} Paket Siap Diambil</p>
                            <p class="text-gray-500 mt-0.5">Segera ambil dan mulai pengantaran.</p>
                        </div>
                    </a>
                @endif

                @if ($todayCashPendingDeposit > 0)
                    <div class="flex items-start gap-2.5 p-2 rounded-xl bg-amber-50/70 border border-amber-100">
                        <span class="w-2 h-2 rounded-full bg-amber-600 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-amber-900">Setoran Tunai Rp {{ number_format($todayCashPendingDeposit, 0, ',', '.') }}</p>
                            <p class="text-amber-700 mt-0.5">Belum disetor ke kasir toko hari ini.</p>
                        </div>
                    </div>
                @endif

                @if ($disiapkanCount === 0 && $diantarCount === 0 && $unassignedCount === 0 && $todayCashPendingDeposit <= 0)
                    <div class="py-3 text-center text-[11px] text-gray-400">
                        Semua aman, belum ada pengingat pengiriman baru.
                    </div>
                @endif
            </div>

            <!-- Popover Menu Akun & Keluar -->
            <div id="courier-account-menu"
                class="js-courier-popover hidden absolute right-0 top-12 w-60 bg-white rounded-2xl border border-gray-100 shadow-xl p-2 z-30 divide-y divide-gray-100">
                <div class="px-3 py-2">
                    <p class="text-xs font-bold text-gray-900 truncate">{{ $user->name }}</p>
                    <p class="text-[11px] text-gray-400 truncate">{{ $user->email }}</p>
                </div>
                <div class="py-1">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <span>Profil Akun</span>
                    </a>
                </div>
                <div class="pt-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer text-left">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" x2="9" y1="12" y2="12"/>
                            </svg>
                            <span>Keluar Akun</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 2. Tanggal & Nama Kurir -->
        <div class="text-[11px] text-gray-500 px-0.5">
            <span>{{ $currentDateFormatted }} &bull; <span class="font-semibold text-gray-800">{{ $user->name }}</span></span>
        </div>

        <!-- 3. Hero Card: Pengiriman Saya Hari Ini -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/90 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                    PENGIRIMAN SAYA HARI INI
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0">
                    HANYA TUGAS ANDA
                </span>
            </div>

            <div>
                <div class="flex items-baseline gap-1.5 text-gray-900">
                    <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                        {{ $todayTotalCount }}
                    </span>
                    <span class="text-sm font-semibold text-gray-500">paket</span>
                </div>
            </div>

            <div class="grid grid-cols-2 pt-2 border-t border-gray-50 text-[11px]">
                <div class="space-y-0.5 pr-2">
                    <p class="text-gray-400 text-[10px]">Sudah terkirim</p>
                    <p class="font-bold text-gray-800 tabular-nums">{{ $terkirimCount }} dari {{ $todayTotalCount }} paket</p>
                    <p class="text-gray-500 text-[10px] tabular-nums">Sisa: {{ $todayRemainingCount }} paket</p>
                </div>
                <div class="space-y-0.5 pl-2 border-l border-gray-50">
                    <p class="text-gray-400 text-[10px]">Tunai diterima</p>
                    <p class="font-bold text-gray-800 tabular-nums">Rp {{ number_format($todayCashCollected, 0, ',', '.') }}</p>
                    @if ($todayCashPendingDeposit > 0)
                        <p class="text-amber-700 font-medium text-[10px]">Belum disetor ke kasir</p>
                    @elseif ($todayCashCollected > 0)
                        <p class="text-emerald-700 font-medium text-[10px]">Sudah disetor ke kasir</p>
                    @else
                        <p class="text-gray-500 text-[10px]">Belum ada setoran tunai</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4. CTA Utama: Lanjutkan Pengiriman -->
        @if ($primaryDelivery)
            <a href="{{ route('courier.status.index', ['delivery' => $primaryDelivery['id']]) }}"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white rounded-2xl p-4 shadow-[0_6px_20px_-6px_rgba(23,54,40,0.45)] flex items-center justify-between gap-3 transition-all">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                            <path d="M15 18H9"/>
                            <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                            <circle cx="17" cy="18" r="2"/>
                            <circle cx="7" cy="18" r="2"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold leading-tight">Lanjutkan Pengiriman</p>
                        <p class="text-[11px] text-emerald-200/80 mt-0.5 truncate">
                            {{ $primaryDelivery['resi_code'] }} &bull; {{ $primaryDelivery['customer_name'] }} &bull; {{ $primaryDelivery['address'] }}
                        </p>
                    </div>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/90 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        @else
            <a href="{{ route('courier.deliveries.index') }}"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white rounded-2xl p-4 shadow-[0_6px_20px_-6px_rgba(23,54,40,0.45)] flex items-center justify-between gap-3 transition-all">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                            <path d="M15 18H9"/>
                            <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                            <circle cx="17" cy="18" r="2"/>
                            <circle cx="7" cy="18" r="2"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold leading-tight">Lihat Daftar Pengiriman</p>
                        <p class="text-[11px] text-emerald-200/80 mt-0.5 truncate">
                            {{ $unassignedCount > 0 ? $unassignedCount.' pengiriman baru tersedia untuk diambil' : 'Tidak ada pengiriman aktif saat ini' }}
                        </p>
                    </div>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/90 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        @endif

        <!-- 5. Ringkasan Status (3 Kolom) -->
        <div class="grid grid-cols-3 gap-2.5">
            <a href="{{ route('courier.deliveries.index', ['status' => 'disiapkan']) }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                        <path d="m3.3 7 8.7 5 8.7-5"/>
                        <path d="M12 22V12"/>
                    </svg>
                </div>
                <span class="text-base font-extrabold text-gray-900 leading-none tabular-nums">{{ $disiapkanCount }}</span>
                <span class="text-[11px] font-semibold text-gray-600 leading-tight">Disiapkan</span>
            </a>

            <a href="{{ route('courier.deliveries.index', ['status' => 'diantar']) }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-800 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                        <path d="M15 18H9"/>
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                        <circle cx="17" cy="18" r="2"/>
                        <circle cx="7" cy="18" r="2"/>
                    </svg>
                </div>
                <span class="text-base font-extrabold text-gray-900 leading-none tabular-nums">{{ $diantarCount }}</span>
                <span class="text-[11px] font-semibold text-gray-600 leading-tight">Diantar</span>
            </a>

            <a href="{{ route('courier.deliveries.index', ['status' => 'terkirim']) }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <span class="text-base font-extrabold text-gray-900 leading-none tabular-nums">{{ $terkirimCount }}</span>
                <span class="text-[11px] font-semibold text-gray-600 leading-tight">Terkirim</span>
            </a>
        </div>

        <!-- 6. Card: Antrean Pengiriman -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs sm:text-sm font-bold text-gray-900">Antrean Pengiriman</h3>
                <a href="{{ route('courier.deliveries.index') }}" class="text-[11px] font-semibold text-[#173628] hover:text-black flex items-center gap-1 transition">
                    <span>Lihat Semua</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="divide-y divide-gray-50 pt-1">
                @forelse ($queueDeliveries as $item)
                    @php
                        $badgeClasses = match ($item['queue_payment_badge']) {
                            'KASBON' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        };
                    @endphp
                    <a href="{{ route('courier.status.index', ['delivery' => $item['id']]) }}"
                        class="w-full py-2.5 flex items-center justify-between gap-3 first:pt-0 last:pb-0 text-left hover:bg-gray-50/70 -mx-1.5 px-1.5 rounded-xl transition">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 leading-tight truncate">{{ $item['customer_name'] }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5 font-medium">
                                {{ $item['resi_code'] }} &bull; {{ $item['scheduled_time'] }}
                            </p>
                        </div>

                        <div class="text-right shrink-0 space-y-1">
                            <p class="text-xs font-extrabold text-gray-900 tabular-nums">
                                Rp {{ number_format($item['total_amount'], 0, ',', '.') }}
                            </p>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border {{ $badgeClasses }}">
                                {{ $item['queue_payment_badge'] }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="py-6 text-center space-y-1.5">
                        <p class="text-xs font-semibold text-gray-600">Belum ada antrean pengiriman</p>
                        <p class="text-[11px] text-gray-400">Tugas pengiriman yang ditugaskan kepada Anda akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function closeCourierHeaderPopovers() {
                document.querySelectorAll('.js-courier-popover').forEach((el) => el.classList.add('hidden'));
            }

            function toggleCourierHeaderPopover(targetId, otherId) {
                const target = document.getElementById(targetId);
                const other = document.getElementById(otherId);
                if (other) other.classList.add('hidden');
                if (target) target.classList.toggle('hidden');
            }

            document.addEventListener('click', (event) => {
                const isButton = event.target.closest('button[aria-label="Notifikasi"], button[aria-label="Menu Akun"]');
                const isInsidePopover = event.target.closest('.js-courier-popover');
                if (!isButton && !isInsidePopover) {
                    closeCourierHeaderPopovers();
                }
            });
        </script>
    @endpush
</x-app-layout>
