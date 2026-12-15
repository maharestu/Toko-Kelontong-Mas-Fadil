<x-app-layout :title="'Daftar Pengiriman - '.config('app.name')" active="pengiriman">
    <div
        id="courier-deliveries-page"
        data-page="courier-deliveries"
        data-index-url="{{ route('courier.deliveries.index') }}"
        data-server-filtered="{{ ($search !== '' || $filter !== 'all') ? '1' : '0' }}"
        class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5"
    >
        <!-- 1. Header Judul & Status Kurir -->
        <div class="flex items-center justify-between pt-0.5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Daftar Pengiriman</h1>
            </div>
        </div>

        <!-- 2. Search Bar -->
        <form id="deliveries-search-form" action="{{ route('courier.deliveries.index') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="status" value="{{ $filter }}">
            @endif
            @if ($sortBy !== 'nearest')
                <input type="hidden" name="sort" value="{{ $sortBy }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" id="deliveries-search-input" name="search" value="{{ $search }}" autocomplete="off" placeholder="Cari resi #KRM / nama penerima..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium">
            <a id="deliveries-search-clear" href="{{ route('courier.deliveries.index', array_filter(['status' => $filter !== 'all' ? $filter : null, 'sort' => $sortBy !== 'nearest' ? $sortBy : null])) }}"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer {{ $search !== '' ? '' : 'hidden' }}" aria-label="Hapus pencarian">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </a>
        </form>

        <div id="deliveries-list-container" class="space-y-4">
            @include('deliveries.partials.list')
        </div>
    </div>
</x-app-layout>
