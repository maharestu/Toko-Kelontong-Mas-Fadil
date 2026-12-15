<!-- Daftar Kartu Produk -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 sm:gap-3 mb-5">
    @forelse ($products as $product)
        @php
            $isLowStock = ($product->stock <= 10);
        @endphp
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between gap-3 hover:border-gray-200 transition-all">
            <!-- Foto & Informasi Produk -->
            <div class="flex items-center gap-3 min-w-0">
                <!-- Thumbnail Image -->
                <div class="w-12 h-12 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center overflow-hidden shrink-0 text-gray-400">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        <svg class="w-6 h-6 stroke-[1.6] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    @endif
                </div>

                <!-- Teks Info -->
                <div class="min-w-0">
                    <h3 class="text-sm font-bold text-gray-900 truncate">{{ $product->name }}</h3>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">
                        {{ $product->category->name ?? 'Umum' }} &bull; Beli: Rp {{ number_format($product->current_purchase_price, 0, ',', '.') }}
                    </p>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="text-sm font-bold text-gray-900">
                            Rp {{ number_format($product->current_selling_price, 0, ',', '.') }}
                        </span>
                        @if ($isLowStock)
                            <span class="bg-rose-50 text-rose-700 text-[11px] font-bold px-2 py-0.5 rounded-full inline-flex items-center">
                                {{ $product->stock }} {{ $product->unit }}
                            </span>
                        @else
                            <span class="bg-gray-100 text-gray-700 text-[11px] font-medium px-2 py-0.5 rounded-full inline-flex items-center">
                                {{ $product->stock }} {{ $product->unit }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi di Kanan -->
            <div class="flex items-center gap-1 shrink-0">
                <!-- Edit Button -->
                <a 
                    href="{{ route('products.edit', $product) }}"
                    title="Edit Produk"
                    class="p-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </a>

                <!-- Delete Button -->
                <button 
                    type="button" 
                    onclick="openDeleteProductModal({{ $product->id }}, '{{ addslashes($product->name) }}')"
                    title="Hapus Produk"
                    class="p-2.5 rounded-xl bg-gray-100 hover:bg-rose-50 text-gray-700 hover:text-rose-600 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </div>
        </div>
    @empty
        <div class="md:col-span-2 xl:col-span-3 bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-500">
            <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <p class="text-sm font-semibold text-gray-700">Tidak ada produk ditemukan</p>
            <p class="text-xs text-gray-400 mt-0.5">Coba ubah kata kunci pencarian atau filter kategori.</p>
        </div>
    @endforelse
</div>

<!-- Pagination -->
@if ($products->hasPages())
    <div class="mb-4">
        {{ $products->links() }}
    </div>
@endif
