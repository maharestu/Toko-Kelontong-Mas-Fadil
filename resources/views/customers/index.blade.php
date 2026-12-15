<x-app-layout :title="'Customer - '.config('app.name')" active="customer">
    <div
        id="kasir-customers-page"
        data-page="kasir-customers"
        data-index-url="{{ route('customers.index') }}"
        data-server-filtered="{{ ($search !== '' || $filter !== 'all') ? '1' : '0' }}"
        class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5"
    >

        <!-- 1. Header Customer -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Kelola Kustomer</h1>
            </div>
            <a
                href="{{ route('customers.create') }}"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.98] text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <line x1="19" x2="19" y1="8" y2="14"/>
                    <line x1="22" x2="16" y1="11" y2="11"/>
                </svg>
                <span>Tambah</span>
            </a>
        </div>

        <!-- 2. Search Bar -->
        <form id="customers-search-form" action="{{ route('customers.index') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            @if ($sortBy !== 'newest')
                <input type="hidden" name="sort" value="{{ $sortBy }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                id="customers-search-input"
                name="search"
                value="{{ $search }}"
                autocomplete="off"
                placeholder="Cari nama atau no. HP..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
            >
            <a
                id="customers-search-clear"
                href="{{ route('customers.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'sort' => $sortBy !== 'newest' ? $sortBy : null])) }}"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer {{ $search !== '' ? '' : 'hidden' }}"
                aria-label="Hapus pencarian"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </a>
        </form>

        <div id="customers-list-container" class="space-y-3">
            @include('customers.partials.list')
        </div>

        <!-- Modal Konfirmasi Hapus Customer -->
        <div id="modal-delete-customer" class="js-customer-modal fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs hidden" role="dialog" aria-modal="true">
            <div onclick="event.stopPropagation()" class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-gray-100 space-y-4">
                <h3 class="text-lg font-bold text-gray-900">Hapus Customer?</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Hapus <span id="delete_customer_name" class="font-bold text-gray-900"></span> dari daftar pelanggan?
                </p>
                <form id="form-delete-customer" action="" method="POST" class="flex items-center gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="closeCustomerModal('modal-delete-customer')" class="flex-1 py-2.5 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btn-confirm-delete-customer" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-xl text-xs font-semibold text-white cursor-pointer">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
