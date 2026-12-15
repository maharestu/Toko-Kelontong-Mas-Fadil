<!-- Subheader Info Katalog -->
<div class="flex items-center justify-between text-xs px-0.5 pt-1">
    <div class="text-gray-400 font-bold uppercase tracking-wider text-[10px] sm:text-[11px]">
        <span id="kasir-active-products-count" class="text-gray-600 font-extrabold">{{ $products->count() }}</span> PRODUK AKTIF
    </div>
</div>

<!-- Grid Katalog Produk (Responsif hingga 5 Kolom di Desktop) -->
<div id="kasir-products-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-2.5 sm:gap-3.5 {{ $products->isNotEmpty() ? '' : 'hidden' }}">
    @foreach ($products as $product)
        @php
            $qtyInCart = $cartQtyByProduct[$product->id] ?? 0;
            $categoryName = $product->category->name ?? 'Umum';
            $unitLabel = $product->unit ?? 'pcs';
        @endphp
        <div
            class="js-kasir-product-card bg-white rounded-2xl p-2.5 sm:p-3 border border-gray-100 shadow-[0_2px_8px_-2px_rgba(0,0,0,0.04)] flex flex-col justify-between hover:border-gray-200 hover:shadow-md transition-all relative group"
            data-product-id="{{ $product->id }}"
            data-category-id="{{ $product->category_id ?? 0 }}"
            data-search-text="{{ mb_strtolower($product->name.' '.$categoryName) }}"
            data-stock="{{ (int) $product->stock }}"
            data-price="{{ (float) $product->current_selling_price }}"
        >
            <!-- Thumbnail Produk & Badge Overlay -->
            <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-gray-50 border border-gray-100/80 mb-2 flex items-center justify-center">
                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-gray-50 to-gray-100/80 p-2 text-center select-none">
                        <div class="w-9 h-9 rounded-xl bg-white border border-gray-200/60 shadow-xs flex items-center justify-center text-gray-500 mb-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-[1.6]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3.3 7 8.7 5 8.7-5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 22V12"/>
                            </svg>
                        </div>
                        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider truncate max-w-full">{{ $categoryName }}</span>
                    </div>
                @endif

                <!-- Badge Kiri Atas: 'X di keranjang' -->
                <div class="js-card-cart-badge absolute top-1.5 left-1.5 bg-[#173628]/95 backdrop-blur-xs text-white text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-lg shadow-sm flex items-center gap-1 z-10 transition-all {{ $qtyInCart > 0 ? '' : 'hidden' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="8" cy="21" r="1"/>
                        <circle cx="19" cy="21" r="1"/>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                    </svg>
                    <span class="js-card-cart-qty-label">{{ $qtyInCart }} di keranjang</span>
                </div>

                @if ($product->stock <= 10 && $product->stock > 0)
                    <!-- Badge Kiri Atas: 'Stok Menipis' -->
                    <div class="js-card-low-stock-badge absolute top-1.5 left-1.5 bg-amber-600/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md shadow-xs flex items-center gap-1 z-10 {{ $qtyInCart > 0 ? 'hidden' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                        <span>Stok Menipis</span>
                    </div>
                @endif

                @if ($product->stock > 0)
                    <!-- Badge Kanan Bawah: 'Sisa X' -->
                    <div class="absolute bottom-1.5 right-1.5 bg-white/95 backdrop-blur-xs text-gray-800 text-[9px] font-bold px-1.5 py-0.5 rounded-md shadow-xs border border-gray-100 z-10">
                        <span>Sisa {{ $product->stock }} {{ $unitLabel }}</span>
                    </div>
                @else
                    <!-- Overlay jika Stok Habis -->
                    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-[1px] flex items-center justify-center z-20">
                        <span class="bg-gray-900/90 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-md tracking-wider uppercase shadow-xs">
                            HABIS
                        </span>
                    </div>
                @endif
            </div>

            <!-- Info Produk -->
            <div class="space-y-1">
                <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-gray-400 truncate">
                    <span>{{ $categoryName }}</span>
                </div>

                <h3 class="text-xs sm:text-sm font-bold text-gray-900 leading-snug line-clamp-2 h-8 sm:h-9" title="{{ $product->name }}">{{ $product->name }}</h3>
            </div>

            <!-- Baris Bawah: Harga & Tombol Stepper -->
            <div class="flex items-end justify-between gap-1.5 mt-2.5 pt-2 border-t border-gray-50">
                <div class="min-w-0">
                    <span class="text-[9px] text-gray-400 block leading-tight">Harga Satuan</span>
                    <span class="text-xs sm:text-sm font-extrabold text-gray-900 tracking-tight block truncate tabular-nums">Rp {{ number_format($product->current_selling_price, 0, ',', '.') }}</span>
                </div>

                <div class="shrink-0 js-card-stepper-area">
                    <div class="js-cart-single-add-wrap {{ $qtyInCart === 0 ? '' : 'hidden' }}">
                        <form method="POST" action="{{ route('cashier.cart.add', $product) }}" class="js-cart-action-form" data-action="add" data-product-id="{{ $product->id }}">
                            @csrf
                            <input type="hidden" name="redirect_to" value="index">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                            <button
                                type="submit"
                                @disabled($product->stock <= 0)
                                class="js-cart-add-btn w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed text-gray-800 flex items-center justify-center font-bold text-sm transition-all cursor-pointer shadow-2xs"
                                title="Tambah ke Keranjang"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                            </button>
                        </form>
                    </div>

                    <div class="js-cart-stepper-wrap flex items-center gap-1 bg-gray-50 p-0.5 rounded-xl border border-gray-100 shadow-2xs {{ $qtyInCart > 0 ? '' : 'hidden' }}">
                        <form method="POST" action="{{ route('cashier.cart.decrease', $product) }}" class="js-cart-action-form" data-action="decrease" data-product-id="{{ $product->id }}">
                            @csrf
                            <input type="hidden" name="redirect_to" value="index">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                            <button
                                type="submit"
                                class="w-6 h-6 rounded-lg bg-white hover:bg-gray-200 active:scale-90 text-gray-700 flex items-center justify-center font-bold text-xs shadow-xs transition-all cursor-pointer"
                                title="Kurangi dari Keranjang"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                </svg>
                            </button>
                        </form>

                        <span class="js-card-stepper-qty text-xs font-bold text-gray-900 px-1 min-w-[14px] text-center tabular-nums">{{ $qtyInCart }}</span>

                        <form method="POST" action="{{ route('cashier.cart.add', $product) }}" class="js-cart-action-form" data-action="add" data-product-id="{{ $product->id }}">
                            @csrf
                            <input type="hidden" name="redirect_to" value="index">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                            <button
                                type="submit"
                                @disabled($qtyInCart >= $product->stock)
                                class="js-cart-add-btn w-6 h-6 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition-all cursor-pointer"
                                title="Tambah ke Keranjang"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Pesan jika Pencarian / Filter Kosong -->
<div id="kasir-products-empty" class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 my-4 shadow-2xs {{ $products->isNotEmpty() ? 'hidden' : '' }}">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <circle cx="11" cy="11" r="8"/>
        <path d="m21 21-4.3-4.3"/>
    </svg>
    <p class="text-sm font-semibold text-gray-700">Produk Tidak Ditemukan</p>
</div>
