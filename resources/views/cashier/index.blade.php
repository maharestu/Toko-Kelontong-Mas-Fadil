<x-app-layout :title="'Kasir - '.config('app.name')" active="kasir">
    <div class="min-h-full">
        <!-- Konten Utama Halaman Kasir -->
        <div class="px-4 pt-4 sm:px-5 sm:pt-5 {{ $totalItemCount > 0 ? 'pb-20' : 'pb-4 sm:pb-5' }} space-y-3.5">

            <!-- 1. Header Judul & Status Kasir -->
            <div class="flex items-center justify-between pt-0.5">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">Katalog Kasir</h1>
                </div>
            </div>

            <!-- 2. Search Bar -->
            <form action="{{ route('cashier.index') }}" method="GET" class="relative">
                @if ($selectedCategory !== 'all')
                    <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                @endif

                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama produk..."
                    class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
                >
                @if ($search !== '')
                    <a
                        href="{{ route('cashier.index', $selectedCategory !== 'all' ? ['category_id' => $selectedCategory] : []) }}"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
                        aria-label="Hapus pencarian"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </a>
                @endif
            </form>

            <!-- 3. Kategori Chips (Horizontal Scroll) -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 -mx-1 px-1">
                <a
                    href="{{ route('cashier.index', $search !== '' ? ['search' => $search] : []) }}"
                    class="text-xs px-4 py-2 rounded-xl shrink-0 transition-all cursor-pointer {{ $selectedCategory === 'all' ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}"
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
                        class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition-all cursor-pointer whitespace-nowrap {{ $isCatActive ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>

            <!-- 4. Subheader Info Katalog -->
            <div class="flex items-center justify-between text-xs px-0.5 pt-1">
                <div class="text-gray-400 font-bold uppercase tracking-wider text-[10px] sm:text-[11px]">
                    <span class="text-gray-600 font-extrabold">{{ $products->count() }}</span> PRODUK AKTIF
                </div>
            </div>

            <!-- 5. Grid Katalog Produk (2 Kolom) -->
            @if ($products->isNotEmpty())
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    @foreach ($products as $product)
                        @php
                            $qtyInCart = $cartQtyByProduct[$product->id] ?? 0;
                            $categoryName = $product->category->name ?? 'Umum';
                            $unitLabel = $product->unit ?? 'pcs';
                        @endphp
                        <div class="bg-white rounded-2xl p-2.5 sm:p-3 border border-gray-100 shadow-[0_2px_8px_-2px_rgba(0,0,0,0.04)] flex flex-col justify-between hover:border-gray-200 hover:shadow-md transition-all relative group">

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

                                @if ($qtyInCart > 0)
                                    <!-- Badge Kiri Atas: 'X di keranjang' -->
                                    <div class="absolute top-1.5 left-1.5 bg-[#173628]/95 backdrop-blur-xs text-white text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-lg shadow-sm flex items-center gap-1 z-10 transition-all">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="8" cy="21" r="1"/>
                                            <circle cx="19" cy="21" r="1"/>
                                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                                        </svg>
                                        <span>{{ $qtyInCart }} di keranjang</span>
                                    </div>
                                @elseif ($product->stock <= 10 && $product->stock > 0)
                                    <!-- Badge Kiri Atas: 'Stok Menipis' -->
                                    <div class="absolute top-1.5 left-1.5 bg-amber-600/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md shadow-xs flex items-center gap-1 z-10">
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

                                <div class="shrink-0">
                                    @if ($qtyInCart === 0)
                                        <form method="POST" action="{{ route('cashier.cart.add', $product) }}" class="js-preserve-scroll">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="index">
                                            <input type="hidden" name="search" value="{{ $search }}">
                                            <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                                            <button
                                                type="submit"
                                                @disabled($product->stock <= 0)
                                                class="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed text-gray-800 flex items-center justify-center font-bold text-sm transition-all cursor-pointer shadow-2xs"
                                                title="Tambah ke Keranjang"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <div class="flex items-center gap-1 bg-gray-50 p-0.5 rounded-xl border border-gray-100 shadow-2xs">
                                            <form method="POST" action="{{ route('cashier.cart.decrease', $product) }}" class="js-preserve-scroll">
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

                                            <span class="text-xs font-bold text-gray-900 px-1 min-w-[14px] text-center tabular-nums">{{ $qtyInCart }}</span>

                                            <form method="POST" action="{{ route('cashier.cart.add', $product) }}" class="js-preserve-scroll">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="index">
                                                <input type="hidden" name="search" value="{{ $search }}">
                                                <input type="hidden" name="category_id" value="{{ $selectedCategory }}">
                                                <button
                                                    type="submit"
                                                    @disabled($qtyInCart >= $product->stock)
                                                    class="w-6 h-6 rounded-lg bg-[#173628] hover:bg-[#10271c] active:scale-90 disabled:opacity-40 text-white flex items-center justify-center font-bold text-xs shadow-xs transition-all cursor-pointer"
                                                    title="Tambah ke Keranjang"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>
            @else
                <!-- Pesan jika Pencarian / Filter Kosong -->
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500 my-4 shadow-2xs">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <p class="text-sm font-semibold text-gray-700">Produk Tidak Ditemukan</p>
                </div>
            @endif
        </div>

        <!-- 6. Floating Cart Bar (Fixed di atas Bottom Navigation) -->
        @if ($totalItemCount > 0)
            <div class="fixed bottom-16 left-0 right-0 z-30 pointer-events-none">
                <div class="max-w-[500px] mx-auto px-3.5 pb-2 pt-1">
                    <div class="pointer-events-auto bg-[#173628] text-white rounded-2xl p-3 sm:p-3.5 shadow-[0_8px_25px_-5px_rgba(23,54,40,0.6)] border border-emerald-950/40 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0 border border-white/10">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="8" cy="21" r="1"/>
                                    <circle cx="19" cy="21" r="1"/>
                                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                                </svg>
                                <span class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-500 text-white font-black text-[10px] flex items-center justify-center ring-2 ring-[#173628] shadow-xs tabular-nums">
                                    {{ $totalItemCount }}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] text-emerald-200/90 font-medium truncate">TOTAL TAGIHAN</p>
                                <p class="text-base sm:text-lg font-black tracking-tight text-white leading-tight tabular-nums">Rp {{ number_format($totalCartPrice, 0, ',', '.') }}</p>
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
        @endif

        <!-- Modal Nota / Struk Sukses Transaksi -->
        @include('cashier.partials.receipt-modal')
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const scrollKey = 'scroll_kasir_index';
                const savedScroll = sessionStorage.getItem(scrollKey);
                if (savedScroll !== null) {
                    window.scrollTo(0, parseInt(savedScroll, 10) || 0);
                    sessionStorage.removeItem(scrollKey);
                }

                document.querySelectorAll('.js-preserve-scroll').forEach((form) => {
                    form.addEventListener('submit', () => {
                        sessionStorage.setItem(scrollKey, String(window.scrollY));
                    });
                });
            });
        </script>
    @endpush
</x-app-layout>
