<x-app-layout :title="'Home Kurir - '.config('app.name')" active="home">
    @php
        $hasAlerts = ($disiapkanCount + $diantarCount + $unassignedCount) > 0 || $todayCashPendingDeposit > 0;
    @endphp

    <div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-6">

        <!-- 1. Header Profil & Toko -->
        <x-dashboard-header
            :user="$user"
            :role-label="'Kurir • '.$user->name"
            :has-alerts="$hasAlerts"
            notification-title="Info Pengiriman"
        >
            <x-slot:notifications>
                @if ($unassignedCount > 0)
                    <a href="{{ route('courier.deliveries.index') }}" class="block p-2 rounded-xl bg-emerald-50/70 border border-emerald-100 hover:bg-emerald-50 transition">
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-emerald-900">{{ $unassignedCount }} Order Pengiriman Baru</p>
                            <p class="text-emerald-700 mt-0.5">Tap untuk ambil tugas pengiriman dari kasir.</p>
                        </div>
                    </a>
                @endif

                @if ($diantarCount > 0)
                    <a href="{{ route('courier.deliveries.index', ['status' => 'diantar']) }}" class="block p-2 rounded-xl bg-amber-50/80 border border-amber-100 hover:bg-amber-50 transition">
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-amber-900">{{ $diantarCount }} Paket Sedang Diantar</p>
                            <p class="text-amber-700 mt-0.5">Perbarui status saat paket diterima pelanggan.</p>
                        </div>
                    </a>
                @endif

                @if ($disiapkanCount > 0)
                    <a href="{{ route('courier.deliveries.index', ['status' => 'disiapkan']) }}" class="block p-2 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition">
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-gray-800">{{ $disiapkanCount }} Paket Siap Diambil</p>
                            <p class="text-gray-500 mt-0.5">Segera ambil dan mulai pengantaran.</p>
                        </div>
                    </a>
                @endif

                @if ($todayCashPendingDeposit > 0)
                    <div class="p-2 rounded-xl bg-amber-50/70 border border-amber-100">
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
            </x-slot:notifications>
        </x-dashboard-header>

        <!-- 2. Tanggal & Nama Kurir -->
        <div class="text-[11px] text-gray-500 px-0.5">
            <span>{{ $currentDateFormatted }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
        <div class="lg:col-span-5 space-y-4">
        <!-- 3. Hero Card: Pengiriman Saya Hari Ini -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/90 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                    PENGIRIMAN SAYA HARI INI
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

        <!-- 4. CTA Utama: Lihat Daftar Pengiriman & Perbarui Status Pengiriman -->
        <div class="space-y-2.5">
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
                    </div>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/90 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('courier.status.index', $primaryDelivery ? ['delivery' => $primaryDelivery['id']] : []) }}"
                class="bg-white hover:bg-gray-50 active:scale-[0.99] text-gray-900 rounded-2xl p-4 border border-gray-200/80 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-center justify-between gap-3 transition-all">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#173628] border border-emerald-100 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold leading-tight text-gray-900">Perbarui Status Pengiriman</p>
                        @if ($primaryDelivery)
                            <p class="text-[11px] text-gray-500 mt-0.5 truncate">
                                {{ $primaryDelivery['resi_code'] }} &bull; {{ $primaryDelivery['customer_name'] }} &bull; {{ $primaryDelivery['address'] }}
                            </p>
                        @endif
                    </div>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- 5. Ringkasan Status (Info Saja, 3 Kolom) -->
        <div class="grid grid-cols-3 gap-2.5">
            <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 text-center">
                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                        <path d="m3.3 7 8.7 5 8.7-5"/>
                        <path d="M12 22V12"/>
                    </svg>
                </div>
                <span class="text-base font-extrabold text-gray-900 leading-none tabular-nums">{{ $disiapkanCount }}</span>
                <span class="text-[11px] font-semibold text-gray-600 leading-tight">Disiapkan</span>
            </div>

            <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 text-center">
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
            </div>

            <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-1.5 text-center">
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <span class="text-base font-extrabold text-gray-900 leading-none tabular-nums">{{ $terkirimCount }}</span>
                <span class="text-[11px] font-semibold text-gray-600 leading-tight">Terkirim</span>
            </div>
        </div>

        </div>

        <!-- 6. Card: Antrean Pengiriman -->
        <div class="lg:col-span-7 bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs sm:text-sm font-bold text-gray-900">Antrean Pengiriman</h3>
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
                    </div>
                @endforelse
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
