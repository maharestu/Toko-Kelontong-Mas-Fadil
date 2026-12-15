@props([
    'active' => null,
])

@php
    $user = Auth::user();
    $canManageProducts = $user?->isAdmin() ?? false;
    $isKasirUser = $user?->isKasir() ?? false;
    $isKurirUser = $user?->isKurir() ?? false;
    $kasirCartCount = $isKasirUser ? \App\Services\CashierCartService::totalItemCount($user?->id) : 0;

    $isHome = $active
        ? $active === 'home'
        : (request()->routeIs('dashboard') || request()->routeIs('cashier.history'));
    $isPengiriman = $active ? $active === 'pengiriman' : request()->routeIs('courier.deliveries.*');
    $isStatus = $active ? $active === 'status' : request()->routeIs('courier.status.*');
    $isProduk = $active ? $active === 'produk' : (request()->routeIs('products.*') || request()->routeIs('categories.*'));
    $isKasir = $active ? $active === 'kasir' : (request()->routeIs('cashier.index') || request()->routeIs('sales.*'));
    $isKeranjang = $active ? $active === 'keranjang' : request()->routeIs('cashier.cart*');
    $isCustomer = $active ? $active === 'customer' : request()->routeIs('customers.*');
    $isKasbon = $active ? $active === 'kasbon' : request()->routeIs('kasbon.*');
    $isPoster = $active ? $active === 'poster' : request()->routeIs('promosi.*');
    $isLainnya = $active
        ? $active === 'lainnya'
        : (request()->routeIs('lainnya') || request()->routeIs('restocks.*') || request()->routeIs('laporan*') || request()->routeIs('expenses.*') || request()->routeIs('profile.*') || request()->routeIs('accounts.*'));
    $roleDisplayLabel = match (true) {
        $isKasirUser => 'Kasir',
        $isKurirUser => 'Kurir',
        default => 'Admin',
    };
@endphp

<!-- Adaptive Navigation (Bottom Bar on Mobile/Tablet, Left Sidebar on Desktop lg+) -->
<nav aria-label="Navigasi Utama" class="fixed bottom-0 left-0 right-0 z-40 pointer-events-none lg:inset-y-0 lg:right-auto lg:w-64 lg:pointer-events-auto">
    <div class="pointer-events-auto max-w-[500px] sm:max-w-xl md:max-w-3xl lg:max-w-none mx-auto bg-white/95 backdrop-blur-md border-t border-x border-gray-100 px-3 py-2.5 sm:rounded-t-2xl shadow-[0_-4px_20px_-4px_rgba(0,0,0,0.06)] lg:h-full lg:flex lg:flex-col lg:rounded-none lg:border-t-0 lg:border-l-0 lg:border-r lg:border-gray-200/80 lg:shadow-none lg:bg-white lg:px-4 lg:py-5">
        <!-- Desktop Brand Header -->
        <div class="hidden lg:flex items-center gap-3 px-2 pb-5 border-b border-gray-100 shrink-0">
            <div class="w-10 h-10 rounded-xl bg-[#14281f] text-white flex items-center justify-center font-bold text-sm tracking-wider shadow-sm shrink-0">
                MA
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-900 leading-tight truncate">{{ config('app.name') }}</p>
                <p class="text-[11px] text-gray-400 font-medium truncate">Panel {{ $roleDisplayLabel }}</p>
            </div>
        </div>

        @if ($isKasirUser)
            <div class="grid grid-cols-5 items-center justify-items-center lg:flex lg:flex-col lg:items-stretch lg:gap-1.5 lg:flex-1 lg:mt-5">
                <!-- Home -->
                <a href="{{ route('dashboard') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isHome ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isHome ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="9" x="3" y="3" rx="1"/>
                        <rect width="7" height="5" x="14" y="3" rx="1"/>
                        <rect width="7" height="9" x="14" y="12" rx="1"/>
                        <rect width="7" height="5" x="3" y="16" rx="1"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isHome ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Home</span>
                </a>

                <!-- Kasir -->
                <a href="{{ route('cashier.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isKasir ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isKasir ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M3 9h18"/>
                        <path d="M9 21V9"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isKasir ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Kasir</span>
                </a>

                <!-- Keranjang -->
                <a href="{{ route('cashier.cart') }}" class="relative flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isKeranjang ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <div class="relative shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isKeranjang ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="8" cy="21" r="1"/>
                            <circle cx="19" cy="21" r="1"/>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                        </svg>
                        <span id="bottom-nav-cart-badge"
                            class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-amber-500 text-white text-[9px] font-bold flex items-center justify-center ring-2 ring-white tabular-nums {{ $kasirCartCount > 0 ? '' : 'hidden' }}">
                            {{ $kasirCartCount > 99 ? '99+' : $kasirCartCount }}
                        </span>
                    </div>
                    <span class="text-[10px] lg:text-sm {{ $isKeranjang ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Keranjang</span>
                </a>

                <!-- Customer -->
                <a href="{{ route('customers.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isCustomer ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isCustomer ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isCustomer ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Kustomer</span>
                </a>

                <!-- Kasbon -->
                <a href="{{ route('kasbon.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isKasbon ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isKasbon ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                        <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isKasbon ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Kasbon</span>
                </a>
            </div>
        @elseif ($isKurirUser)
            <div class="grid grid-cols-3 items-center justify-items-center lg:flex lg:flex-col lg:items-stretch lg:gap-1.5 lg:flex-1 lg:mt-5">
                <!-- Home -->
                <a href="{{ route('dashboard') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isHome ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isHome ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isHome ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Home</span>
                </a>

                <!-- Pengiriman -->
                <a href="{{ route('courier.deliveries.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isPengiriman ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isPengiriman ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                        <path d="M15 18H9"/>
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                        <circle cx="17" cy="18" r="2"/>
                        <circle cx="7" cy="18" r="2"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isPengiriman ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Pengiriman</span>
                </a>

                <!-- Status -->
                <a href="{{ route('courier.status.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isStatus ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isStatus ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <path d="m9 14 2 2 4-4"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isStatus ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Status</span>
                </a>
            </div>
        @else
            <div class="grid {{ $canManageProducts ? 'grid-cols-5' : 'grid-cols-4' }} items-center justify-items-center lg:flex lg:flex-col lg:items-stretch lg:gap-1.5 lg:flex-1 lg:mt-5">
                <!-- Home -->
                <a href="{{ route('dashboard') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isHome ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isHome ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isHome ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Home</span>
                </a>

                @if ($canManageProducts)
                    <!-- Produk -->
                    <a href="{{ route('products.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isProduk ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isProduk ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="14" x="2" y="7" rx="2" ry="2"/>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                        </svg>
                        <span class="text-[10px] lg:text-sm {{ $isProduk ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Produk</span>
                    </a>
                @endif

                <!-- Kasir -->
                <a href="{{ route('cashier.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isKasir ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isKasir ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M3 9h18"/>
                        <path d="M9 21V9"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isKasir ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Kasir</span>
                </a>

                <!-- Poster -->
                <a href="{{ route('promosi.index') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isPoster ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isPoster ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                        <circle cx="9" cy="9" r="2"/>
                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isPoster ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Poster</span>
                </a>

                <!-- Lainnya -->
                <a href="{{ route('lainnya') }}" class="flex flex-col lg:flex-row items-center gap-1 lg:gap-3 lg:px-3.5 lg:py-2.5 lg:rounded-xl {{ $isLainnya ? 'text-[#173628] lg:bg-[#eef5f0]' : 'text-gray-400 hover:text-gray-700 lg:text-gray-600 lg:hover:bg-gray-50 lg:hover:text-gray-900 transition' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $isLainnya ? '2.2' : '2' }}" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="1"/>
                        <circle cx="19" cy="12" r="1"/>
                        <circle cx="5" cy="12" r="1"/>
                    </svg>
                    <span class="text-[10px] lg:text-sm {{ $isLainnya ? 'font-semibold text-[#173628]' : 'font-medium' }} tracking-tight">Lainnya</span>
                </a>
            </div>
        @endif

        @if ($user)
            <!-- Desktop Sidebar User Footer -->
            <div class="hidden lg:block pt-4 mt-4 border-t border-gray-100 space-y-2 shrink-0">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl hover:bg-gray-50 transition">
                    <div class="w-8 h-8 rounded-full bg-[#173628] text-white flex items-center justify-center text-xs font-bold shrink-0">
                        {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-gray-900 truncate">{{ $user->name }}</p>
                        <p class="text-[10px] text-gray-400 truncate">{{ $user->email }}</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer text-left">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        @endif
    </div>
</nav>
