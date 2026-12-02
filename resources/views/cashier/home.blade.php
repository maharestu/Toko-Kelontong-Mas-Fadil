<x-app-layout :title="'Home Kasir - '.config('app.name')" active="home">
    @php
        $hasAlerts = ($overdueKasbonCount + $dueTodayKasbonCount + $lowStockCount) > 0;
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
                            BUKA
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 font-normal truncate">Kasir &bull; {{ $shiftName }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <!-- Tombol Notifikasi -->
                <button type="button"
                    onclick="toggleHeaderPopover('kasir-notifications-popover', 'kasir-account-menu')"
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
                    onclick="toggleHeaderPopover('kasir-account-menu', 'kasir-notifications-popover')"
                    aria-label="Menu Akun"
                    class="w-8 h-8 rounded-full bg-[#173628] text-white flex items-center justify-center text-xs font-semibold shadow-sm hover:bg-[#10271c] transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </button>
            </div>

            <!-- Popover Notifikasi -->
            <div id="kasir-notifications-popover"
                class="js-header-popover hidden absolute right-0 top-12 w-72 bg-white rounded-2xl border border-gray-100 shadow-xl p-3.5 z-30 space-y-2.5">
                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                    <span class="text-xs font-bold text-gray-900">Info Operasional</span>
                    <button type="button" onclick="closeAllHeaderPopovers()" class="text-[11px] text-gray-400 hover:text-gray-600 cursor-pointer">Tutup</button>
                </div>

                @if ($overdueKasbonCount > 0)
                    <a href="{{ route('kasbon.index', ['filter' => 'overdue']) }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-rose-50/70 border border-rose-100 hover:bg-rose-50 transition">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-rose-800">{{ $overdueKasbonCount }} Nota Kasbon Lewat Tempo</p>
                            <p class="text-rose-600 mt-0.5">Tap untuk buka daftar kasbon jatuh tempo.</p>
                        </div>
                    </a>
                @endif

                @if ($dueTodayKasbonCount > 0)
                    <a href="{{ route('kasbon.index', ['filter' => 'unpaid']) }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-amber-50/80 border border-amber-100 hover:bg-amber-50 transition">
                        <span class="w-2 h-2 rounded-full bg-amber-500 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-amber-900">{{ $dueTodayKasbonCount }} Kasbon Jatuh Tempo Hari Ini</p>
                            <p class="text-amber-700 mt-0.5">Segera konfirmasi pembayaran ke pelanggan.</p>
                        </div>
                    </a>
                @endif

                @if ($lowStockCount > 0)
                    <a href="{{ route('cashier.index') }}" class="flex items-start gap-2.5 p-2 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition">
                        <span class="w-2 h-2 rounded-full bg-amber-500 mt-1 shrink-0"></span>
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-gray-800">{{ $lowStockCount }} Produk Stok Kritis (&le; 5)</p>
                            <p class="text-gray-500 mt-0.5">Informasikan admin untuk pencatatan restock.</p>
                        </div>
                    </a>
                @endif

                @if ($overdueKasbonCount === 0 && $dueTodayKasbonCount === 0 && $lowStockCount === 0)
                    <div class="py-3 text-center text-[11px] text-gray-400">
                        Semua aman, belum ada pengingat baru.
                    </div>
                @endif
            </div>

            <!-- Popover Menu Akun & Keluar -->
            <div id="kasir-account-menu"
                class="js-header-popover hidden absolute right-0 top-12 w-60 bg-white rounded-2xl border border-gray-100 shadow-xl p-2 z-30 divide-y divide-gray-100">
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

        <!-- 2. Tanggal & Nama Kasir -->
        <div class="text-[11px] text-gray-500 px-0.5">
            <span>{{ $currentDateFormatted }} &bull; <span class="font-semibold text-gray-800">{{ $user->name }}</span></span>
        </div>

        <!-- 3. Hero Card: Penjualan Saya Hari Ini -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/90 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                    PENJUALAN SAYA HARI INI
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0">
                    HANYA TRANSAKSI ANDA
                </span>
            </div>

            <div>
                <div class="flex items-baseline gap-1 text-gray-900">
                    <span class="text-sm font-semibold text-gray-500">Rp</span>
                    <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                        {{ number_format($myTodayTotal, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 pt-2 border-t border-gray-50 text-[11px]">
                <div class="space-y-0.5 pr-2">
                    <p class="text-gray-400 text-[10px]">Jumlah Transaksi</p>
                    <p class="font-bold text-gray-800">{{ $myTodayCount }} nota</p>
                    <p class="text-gray-500 text-[10px] tabular-nums">Rata: Rp {{ number_format($myTodayAvg, 0, ',', '.') }}</p>
                </div>
                <div class="space-y-0.5 pl-2 border-l border-gray-50">
                    <p class="text-gray-400 text-[10px]">Diterima Tunai</p>
                    <p class="font-bold text-gray-800 tabular-nums">Rp {{ number_format($myTodayDirectTotal, 0, ',', '.') }}</p>
                    <p class="text-amber-700 font-medium text-[10px] tabular-nums">Kasbon Rp {{ number_format($myTodayKasbonTotal, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <!-- 4. CTA Utama: Mulai Transaksi Baru -->
        <a href="{{ route('cashier.index') }}"
            class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white rounded-2xl p-4 shadow-[0_6px_20px_-6px_rgba(23,54,40,0.45)] flex items-center justify-between gap-3 transition-all">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="8" cy="21" r="1"/>
                        <circle cx="19" cy="21" r="1"/>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold leading-tight">Mulai Transaksi Baru</p>
                    <p class="text-[11px] text-emerald-200/80 mt-0.5">Buka katalog kasir</p>
                </div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/90 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"/>
                <path d="m12 5 7 7-7 7"/>
            </svg>
        </a>

        <!-- 5. Tombol Aksi Cepat (3 Kolom) -->
        <div class="grid grid-cols-3 gap-2.5">
            <!-- Customer Baru -->
            <a href="{{ route('customers.index', ['action' => 'create']) }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <line x1="19" x2="19" y1="8" y2="14"/>
                        <line x1="22" x2="16" y1="11" y2="11"/>
                    </svg>
                </div>
                <span class="text-[11px] font-semibold text-gray-700 leading-tight">Customer Baru</span>
            </a>

            <!-- Bayar Kasbon -->
            <a href="{{ route('kasbon.index', ['filter' => 'unpaid']) }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                        <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                    </svg>
                </div>
                <span class="text-[11px] font-semibold text-gray-700 leading-tight">Bayar Kasbon</span>
            </a>

            <!-- Riwayat Nota -->
            <a href="{{ route('cashier.history') }}"
                class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-gray-50 text-gray-700 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                        <path d="M8 7h8"/>
                        <path d="M8 11h8"/>
                        <path d="M8 15h5"/>
                    </svg>
                </div>
                <span class="text-[11px] font-semibold text-gray-700 leading-tight">Riwayat Nota</span>
            </a>
        </div>

        <!-- 6. Card: Transaksi Terkini -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs sm:text-sm font-bold text-gray-900">Transaksi Terkini</h3>
                <a href="{{ route('cashier.history') }}" class="text-[11px] font-semibold text-[#173628] hover:text-black flex items-center gap-1 transition">
                    <span>Lihat Semua</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="divide-y divide-gray-50 pt-1">
                @forelse ($recentTransactions as $trx)
                    @php
                        $badgeClasses = match ($trx['badge_label']) {
                            'JATUH TEMPO' => 'bg-rose-50 text-rose-700 border-rose-100',
                            'KASBON' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        };
                    @endphp
                    <button type="button"
                        onclick="openSaleDetailDrawer({{ $trx['id'] }})"
                        class="w-full py-2.5 flex items-center justify-between gap-3 first:pt-0 last:pb-0 text-left hover:bg-gray-50/70 -mx-1.5 px-1.5 rounded-xl transition cursor-pointer">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 leading-tight truncate">{{ $trx['customer_display'] }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5 font-medium">
                                {{ $trx['nota_code'] }} &bull; {{ $trx['short_time_label'] }}
                            </p>
                        </div>

                        <div class="text-right shrink-0 space-y-1">
                            <p class="text-xs font-extrabold text-gray-900 tabular-nums">
                                Rp {{ number_format($trx['total_amount'], 0, ',', '.') }}
                            </p>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border {{ $badgeClasses }}">
                                {{ $trx['badge_label'] }}
                            </span>
                        </div>
                    </button>
                @empty
                    <div class="py-6 text-center space-y-1.5">
                        <p class="text-xs font-semibold text-gray-600">Belum ada transaksi tercatat</p>
                        <p class="text-[11px] text-gray-400">Tap tombol "Mulai Transaksi Baru" untuk mulai melayani pelanggan.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Modal Detail Nota Transaksi -->
        @include('cashier.partials.sale-detail-drawer', ['transactions' => $recentTransactions])

    </div>

    @push('scripts')
        <script>
            function closeAllHeaderPopovers() {
                document.querySelectorAll('.js-header-popover').forEach((el) => el.classList.add('hidden'));
            }

            function toggleHeaderPopover(targetId, otherId) {
                const target = document.getElementById(targetId);
                const other = document.getElementById(otherId);
                if (other) other.classList.add('hidden');
                if (target) target.classList.toggle('hidden');
            }

            document.addEventListener('click', (event) => {
                const isButton = event.target.closest('button[aria-label="Notifikasi"], button[aria-label="Menu Akun"]');
                const isInsidePopover = event.target.closest('.js-header-popover');
                if (!isButton && !isInsidePopover) {
                    closeAllHeaderPopovers();
                }
            });
        </script>
    @endpush
</x-app-layout>
