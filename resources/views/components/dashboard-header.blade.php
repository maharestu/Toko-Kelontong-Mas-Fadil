@props([
    'user',
    'roleLabel' => null,
    'hasAlerts' => false,
    'notificationTitle' => 'Info Operasional',
    'notificationsId' => 'header-notifications-popover',
    'accountMenuId' => 'header-account-menu',
])

<div class="flex items-center justify-between pt-1 relative">
    <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#14281f] text-white flex items-center justify-center font-bold text-sm tracking-wider shadow-sm shrink-0">
            MA
        </div>
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-gray-900 leading-tight truncate">{{ config('app.name') }}</h2>
            <p class="text-[11px] text-gray-400 font-normal truncate">{{ $roleLabel }}</p>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        <!-- Tombol Notifikasi -->
        <button type="button"
            onclick="toggleHeaderPopover('{{ $notificationsId }}', '{{ $accountMenuId }}')"
            aria-label="Notifikasi"
            aria-haspopup="true"
            aria-controls="{{ $notificationsId }}"
            aria-expanded="false"
            class="relative w-8 h-8 rounded-full bg-white border border-gray-100 shadow-xs flex items-center justify-center text-gray-700 hover:bg-gray-50 transition focus:outline-none cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
            </svg>
            @if ($hasAlerts)
                <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-rose-500 ring-2 ring-white"></span>
            @endif
        </button>

        <!-- Tombol Menu Akun -->
        <button type="button"
            onclick="toggleHeaderPopover('{{ $accountMenuId }}', '{{ $notificationsId }}')"
            aria-label="Menu Akun"
            aria-haspopup="true"
            aria-controls="{{ $accountMenuId }}"
            aria-expanded="false"
            class="w-8 h-8 rounded-full bg-[#173628] text-white flex items-center justify-center text-xs font-semibold shadow-sm hover:bg-[#10271c] transition cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
        </button>
    </div>

    <!-- Popover Notifikasi -->
    <div id="{{ $notificationsId }}"
        class="js-header-popover hidden absolute right-0 top-12 w-72 sm:w-80 bg-white rounded-2xl border border-gray-100 shadow-xl p-3.5 z-30 space-y-2.5">
        <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
            <span class="text-xs font-bold text-gray-900">{{ $notificationTitle }}</span>
            <button type="button" onclick="closeAllHeaderPopovers()" class="text-[11px] text-gray-400 hover:text-gray-600 cursor-pointer">Tutup</button>
        </div>

        {{ $notifications ?? '' }}
    </div>

    <!-- Popover Menu Akun -->
    <div id="{{ $accountMenuId }}"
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
