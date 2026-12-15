<x-app-layout :title="'Riwayat Nota - '.config('app.name')" active="home">
    <div
        id="kasir-history-page"
        data-page="kasir-history"
        data-history-url="{{ route('cashier.history') }}"
        data-filter="{{ $filter }}"
        class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5"
    >

        <!-- Header & Back Link -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 hover:text-black mb-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Home</span>
            </a>
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Riwayat Nota</h1>
                </div>
                <div class="text-right bg-emerald-50 border border-emerald-100 rounded-xl px-3 py-1.5 shrink-0">
                    <p class="text-[10px] text-emerald-700 font-semibold">Hari Ini ({{ $todayCount }} nota)</p>
                    <p class="text-xs font-extrabold text-[#173628] tabular-nums">Rp {{ number_format($todayTotal, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <form id="history-search-form" action="{{ route('cashier.history') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" id="history-search-input" name="search" value="{{ $search }}" autocomplete="off" placeholder="Cari no. nota atau nama pelanggan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <a id="history-search-clear" href="{{ route('cashier.history', $filter !== 'all' ? ['filter' => $filter] : []) }}"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 {{ $search !== '' ? '' : 'hidden' }}" aria-label="Hapus pencarian">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </a>
        </form>

        <div id="history-results-container" class="space-y-4">
            @include('history.partials.results')
        </div>
    </div>
</x-app-layout>
