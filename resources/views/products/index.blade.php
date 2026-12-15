<x-app-layout :title="'Kelola Produk - '.config('app.name')" active="produk">
    <div class="px-4 pt-5 pb-6 lg:px-8 lg:py-6 max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex items-start justify-between gap-3 mb-4">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Kelola Produk</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5 flex items-center gap-1.5">
                    <span>{{ $totalProductsCount }} total produk</span>
                    <span>&bull;</span>
                    @if ($lowStockCount > 0)
                        <span class="text-rose-600 font-semibold">
                            {{ $lowStockCount }} perlu restock
                        </span>
                    @else
                        <span class="text-emerald-700 font-semibold">Stok aman</span>
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a 
                    href="{{ route('categories.index') }}" 
                    class="bg-white hover:bg-gray-50 active:scale-[0.98] text-gray-700 border border-gray-200 text-xs font-semibold px-3 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect width="7" height="7" x="3" y="3" rx="1"/>
                        <rect width="7" height="7" x="14" y="3" rx="1"/>
                        <rect width="7" height="7" x="14" y="14" rx="1"/>
                        <rect width="7" height="7" x="3" y="14" rx="1"/>
                    </svg>
                    <span>Kategori</span>
                </a>
                <a 
                    href="{{ route('products.create') }}" 
                    class="bg-[#133c30] hover:bg-[#0e2a22] active:scale-[0.98] text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Produk</span>
                </a>
            </div>
        </div>

        <!-- Bar Pencarian & Dropdown Filter Stok -->
        <form action="{{ route('products.index') }}" method="GET" id="filter-form" class="mb-3 space-y-2">
            @if(request('category_id'))
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            @endif

            <div class="flex items-center gap-2">
                <!-- Input Cari Nama -->
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        id="product-search-input"
                        name="search" 
                        value="{{ request('search') }}"
                        placeholder="Cari nama produk, kategori..." 
                        autocomplete="off"
                        class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-8 py-2.5 placeholder-gray-400 focus:outline-none focus:border-[#133c30] transition-colors"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <button
                        type="button"
                        id="product-search-clear"
                        aria-label="Hapus pencarian"
                        class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer {{ request('search') ? '' : 'hidden' }}"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Dropdown Filter Stok -->
                <div class="relative w-36 shrink-0">
                    <select 
                        id="product-stock-status"
                        name="stock_status" 
                        class="w-full bg-white border border-gray-200 text-gray-800 text-xs rounded-xl pl-3 pr-7 py-2.5 focus:outline-none focus:border-[#133c30] appearance-none font-medium transition-colors cursor-pointer"
                    >
                        <option value="" @selected(!request('stock_status'))>Semua Stok</option>
                        <option value="low" @selected(request('stock_status') === 'low')>Perlu Restock</option>
                        <option value="out" @selected(request('stock_status') === 'out')>Stok Habis</option>
                        <option value="available" @selected(request('stock_status') === 'available')>Stok Tersedia</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
            </div>
        </form>

        <!-- Kategori Filter Badges (Horizontal Scroll di Mobile, Wrap di Desktop) -->
        <div id="category-filter-bar" class="overflow-x-auto md:flex-wrap md:overflow-visible no-scrollbar flex items-center gap-1.5 pb-2 mb-3 cursor-grab active:cursor-grabbing select-none">
            <a 
                href="{{ route('products.index', request()->except('category_id', 'page')) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold shrink-0 transition-colors {{ !request('category_id') ? 'bg-[#133c30] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
            >
                Semua
            </a>
            @foreach ($categories as $cat)
                @php
                    $isCatActive = (request('category_id') == $cat->id);
                    $url = route('products.index', array_merge(request()->except('page'), ['category_id' => $cat->id]));
                @endphp
                <a 
                    href="{{ $url }}" 
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold shrink-0 transition-colors {{ $isCatActive ? 'bg-[#133c30] text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                >
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        <div id="product-list-container">
            @include('products.partials.product-list')
        </div>
    </div>

    <!-- Overlay Konfirmasi Hapus Produk -->
    <x-modal name="modal-delete-product" maxWidth="sm">
        <form id="form-delete-product" method="POST" action="" class="p-6">
            @csrf
            @method('DELETE')
            <div class="py-1">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Hapus Produk?</h3>
                <p class="text-sm text-gray-600 leading-relaxed mb-6">
                    Apakah Anda yakin ingin menghapus produk <span id="delete_product_name" class="font-semibold text-gray-900">“Nama Produk”</span>? Produk akan hilang dari daftar aktif dan katalog kasir, sedangkan riwayat transaksi yang sudah ada tetap aman.
                </p>
                <div class="flex items-center gap-3 w-full">
                    <button 
                        type="button" 
                        x-on:click="$dispatch('close')" 
                        class="flex-1 py-3 px-4 border border-gray-300 rounded-2xl text-sm font-semibold text-gray-800 bg-white hover:bg-gray-50 transition-colors text-center cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="flex-1 py-3 px-4 bg-[#b91c1c] hover:bg-[#991b1b] rounded-2xl text-sm font-semibold text-white transition-colors text-center cursor-pointer shadow-xs"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function openDeleteProductModal(id, name) {
            const form = document.getElementById('form-delete-product');
            const label = document.getElementById('delete_product_name');
            form.action = `/products/${id}`;
            label.textContent = `“${name}”`;
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'modal-delete-product' }));
        }

        (() => {
            const bar = document.getElementById('category-filter-bar');
            if (!bar) return;

            bar.addEventListener('wheel', (e) => {
                if (bar.scrollWidth <= bar.clientWidth) return;
                if (e.deltaY !== 0) {
                    e.preventDefault();
                    bar.scrollLeft += e.deltaY;
                }
            }, { passive: false });

            let isDown = false;
            let startX = 0;
            let scrollLeft = 0;
            let hasDragged = false;

            bar.addEventListener('dragstart', (e) => e.preventDefault());

            bar.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return;
                isDown = true;
                hasDragged = false;
                startX = e.pageX - bar.offsetLeft;
                scrollLeft = bar.scrollLeft;
            });

            window.addEventListener('mouseup', () => {
                isDown = false;
            });

            bar.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                const x = e.pageX - bar.offsetLeft;
                const walk = x - startX;
                if (Math.abs(walk) > 5) {
                    hasDragged = true;
                }
                if (hasDragged) {
                    e.preventDefault();
                    bar.scrollLeft = scrollLeft - walk;
                }
            });

            bar.addEventListener('click', (e) => {
                if (hasDragged) {
                    e.preventDefault();
                    hasDragged = false;
                }
            }, true);
        })();

        (() => {
            const form = document.getElementById('filter-form');
            const searchInput = document.getElementById('product-search-input');
            const clearBtn = document.getElementById('product-search-clear');
            const stockSelect = document.getElementById('product-stock-status');
            const listContainer = document.getElementById('product-list-container');
            const categoryBar = document.getElementById('category-filter-bar');

            if (!form || !searchInput || !listContainer) return;

            let debounceTimer = null;
            let activeController = null;

            function syncClearButton() {
                if (!clearBtn) return;
                clearBtn.classList.toggle('hidden', searchInput.value.trim() === '');
            }

            function buildFilterUrl() {
                const url = new URL(form.action, window.location.origin);
                const formData = new FormData(form);

                for (const [key, value] of formData.entries()) {
                    const trimmed = String(value).trim();
                    if (trimmed !== '') {
                        url.searchParams.set(key, trimmed);
                    }
                }

                return url;
            }

            function syncCategoryLinks(searchValue, stockValue) {
                if (!categoryBar) return;
                categoryBar.querySelectorAll('a').forEach((link) => {
                    const linkUrl = new URL(link.href, window.location.origin);
                    if (searchValue !== '') {
                        linkUrl.searchParams.set('search', searchValue);
                    } else {
                        linkUrl.searchParams.delete('search');
                    }
                    if (stockValue !== '') {
                        linkUrl.searchParams.set('stock_status', stockValue);
                    } else {
                        linkUrl.searchParams.delete('stock_status');
                    }
                    linkUrl.searchParams.delete('page');
                    link.href = linkUrl.toString();
                });
            }

            async function fetchProducts() {
                const targetUrl = buildFilterUrl();

                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                try {
                    const response = await fetch(targetUrl.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                        signal: activeController.signal,
                    });

                    if (!response.ok) return;

                    listContainer.innerHTML = await response.text();
                    window.history.replaceState({}, '', targetUrl.toString());
                    syncCategoryLinks(
                        searchInput.value.trim(),
                        stockSelect ? stockSelect.value.trim() : ''
                    );
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error('Gagal memuat daftar produk:', error);
                    }
                }
            }

            searchInput.addEventListener('input', () => {
                syncClearButton();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(fetchProducts, 250);
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(debounceTimer);
                    fetchProducts();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    searchInput.value = '';
                    syncClearButton();
                    clearTimeout(debounceTimer);
                    searchInput.focus();
                    fetchProducts();
                });
            }

            if (stockSelect) {
                stockSelect.addEventListener('change', () => {
                    clearTimeout(debounceTimer);
                    fetchProducts();
                });
            }

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                clearTimeout(debounceTimer);
                fetchProducts();
            });
        })();
    </script>
    @endpush
</x-app-layout>
