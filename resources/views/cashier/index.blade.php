<x-app-layout :title="'Kasir - '.config('app.name')" active="kasir">
    <div
        id="kasir-catalog-page"
        data-page="kasir-catalog"
        data-server-filtered="{{ ($search !== '' || $selectedCategory !== 'all') ? '1' : '0' }}"
        data-index-url="{{ route('cashier.index') }}"
        data-selected-category="{{ $selectedCategory }}"
        class="min-h-full"
    >
        <!-- Konten Utama Halaman Kasir -->
        <div id="kasir-catalog-content" class="px-4 pt-4 sm:px-5 sm:pt-5 lg:px-8 lg:pt-6 max-w-7xl mx-auto {{ $totalItemCount > 0 ? 'pb-20 lg:pb-24' : 'pb-4 sm:pb-5 lg:pb-8' }} space-y-3.5 lg:space-y-5">

            <!-- 1. Header Judul & Status Kasir -->
            <div class="flex items-center justify-between pt-0.5">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">Katalog Kasir</h1>
                </div>
            </div>

            <!-- Toolbar: Search & Filter -->
            <div class="space-y-3.5 lg:flex lg:items-start lg:gap-4 lg:space-y-0">
            <!-- 2. Search Bar -->
            <form id="kasir-search-form" action="{{ route('cashier.index') }}" method="GET" class="relative lg:w-80 lg:shrink-0">
                <input type="hidden" id="kasir-search-category-hidden" name="category_id" value="{{ $selectedCategory !== 'all' ? $selectedCategory : '' }}">

                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                </div>
                <input
                    type="text"
                    id="kasir-search-input"
                    name="search"
                    value="{{ $search }}"
                    autocomplete="off"
                    placeholder="Cari nama produk..."
                    class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
                >
                <a
                    id="kasir-search-clear"
                    href="{{ route('cashier.index', $selectedCategory !== 'all' ? ['category_id' => $selectedCategory] : []) }}"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer {{ $search !== '' ? '' : 'hidden' }}"
                    aria-label="Hapus pencarian"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </a>
            </form>

            <!-- 3. Kategori Chips (Horizontal Scroll di Mobile, Wrap di Desktop) -->
            <div class="flex items-center gap-2 overflow-x-auto md:flex-wrap md:overflow-visible no-scrollbar py-0.5 -mx-1 px-1 lg:flex-1 lg:min-w-0">
                <a
                    href="{{ route('cashier.index', $search !== '' ? ['search' => $search] : []) }}"
                    data-category-chip="all"
                    class="js-kasir-category-chip text-xs px-4 py-2 rounded-xl shrink-0 transition-all cursor-pointer {{ $selectedCategory === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}"
                >
                    Semua
                </a>
                @foreach ($categories as $category)
                    @php
                        $isCatActive = $selectedCategory === (string) $category->id;
                        $catParams = array_filter([
                            'category_id' => $category->id,
                            'search' => $search !== '' ? $search : null,
                        ]);
                    @endphp
                    <a
                        href="{{ route('cashier.index', $catParams) }}"
                        data-category-chip="{{ $category->id }}"
                        class="js-kasir-category-chip text-xs px-3.5 py-2 rounded-xl shrink-0 transition-all cursor-pointer whitespace-nowrap {{ $isCatActive ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
            </div>

            <!-- 4 & 5. Subheader & Grid Katalog Produk -->
            <div id="kasir-catalog-grid-container" class="space-y-3.5">
                @include('cashier.partials.catalog-grid')
            </div>
        </div>

        <!-- 6. Floating Cart Bar (Fixed di atas Bottom Navigation pada Mobile, Melayang di Bawah Workspace pada Desktop) -->
        <div id="kasir-floating-cart" class="fixed bottom-16 lg:bottom-4 left-0 lg:left-64 right-0 z-30 pointer-events-none {{ $totalItemCount > 0 ? '' : 'hidden' }}">
            <div class="max-w-[500px] sm:max-w-xl md:max-w-3xl lg:max-w-2xl mx-auto px-3.5 sm:px-5 pb-2 pt-1">
                <div class="pointer-events-auto bg-[#173628] text-white rounded-2xl p-3 sm:p-3.5 shadow-[0_8px_25px_-5px_rgba(23,54,40,0.6)] border border-emerald-950/40 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0 border border-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="8" cy="21" r="1"/>
                                <circle cx="19" cy="21" r="1"/>
                                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                            </svg>
                            <span id="kasir-floating-cart-count" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-500 text-white font-black text-[10px] flex items-center justify-center ring-2 ring-[#173628] shadow-xs tabular-nums">
                                {{ $totalItemCount }}
                            </span>
                        </div>

                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-[11px] text-emerald-200/90 font-medium truncate">TOTAL TAGIHAN</p>
                            <p id="kasir-floating-cart-total" class="text-base sm:text-lg font-black tracking-tight text-white leading-tight tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <a
                        href="{{ route('cashier.cart') }}"
                        class="bg-white hover:bg-gray-100 active:scale-95 text-[#173628] text-xs font-bold px-4 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition-all shrink-0 cursor-pointer"
                    >
                        <span>Keranjang</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- Modal Nota / Struk Sukses Transaksi -->
        @include('cashier.partials.receipt-modal')
    </div>
</x-app-layout>
