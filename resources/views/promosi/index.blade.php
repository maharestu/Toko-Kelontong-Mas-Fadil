<x-app-layout :title="'Promosi - '.config('app.name')" active="poster">
    <div class="px-4 pt-4 pb-6 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5">
        <!-- 1. Top Bar / Back to Lainnya -->
        <div class="flex items-center justify-between">
            <a href="{{ route('lainnya') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 hover:text-gray-900 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Lainnya</span>
            </a>

            <button id="reset-form-btn" type="button" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Reset</span>
            </button>
        </div>

        <!-- Header -->
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pembuat Poster Promosi</h1>
            <p class="text-xs text-gray-500 font-medium mt-0.5">
                Desain poster promosi ukuran A4 otomatis resolusi tinggi (PNG) siap kirim ke WhatsApp pelanggan.
            </p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
        <div class="lg:col-span-7 space-y-4">
        <!-- LANGKAH 1: PILIH TEMPLATE POSTER -->
        <section class="bg-white rounded-2xl shadow-xs border border-gray-100 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-[#173628] text-white text-[11px] font-bold flex items-center justify-center">1</span>
                    <h2 class="text-sm font-bold text-gray-900">Pilih Template Poster</h2>
                </div>
                <span class="text-[11px] font-medium text-gray-400">A4 • 4 pilihan</span>
            </div>

            <!-- Grid Template (1, 4, 6, 9 Produk) -->
            <div id="template-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <!-- Dirender dinamis oleh JS -->
            </div>
        </section>

        <!-- LANGKAH 2: PILIH PRODUK -->
        <section class="bg-white rounded-2xl shadow-xs border border-gray-100 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-[#173628] text-white text-[11px] font-bold flex items-center justify-center">2</span>
                    <h2 class="text-sm font-bold text-gray-900">Pilih Produk</h2>
                </div>
                <span id="selected-counter-badge" class="px-2 py-0.5 rounded-full text-[11px] font-semibold font-mono tabular-nums bg-emerald-50 text-emerald-800 border border-emerald-200">
                    4 / 4 produk dipilih
                </span>
            </div>

            <!-- Segmented Control: Pilih Produk | Berdasarkan Kategori -->
            <div class="bg-gray-100 p-1 rounded-xl grid grid-cols-2 gap-1" role="tablist">
                <button type="button" data-mode="individual" class="product-mode-btn py-2 text-xs font-semibold rounded-lg text-gray-500 hover:text-gray-900 transition-all">
                    Pilih Produk
                </button>
                <button type="button" data-mode="category" class="product-mode-btn py-2 text-xs font-semibold rounded-lg bg-white text-[#173628] shadow-xs transition-all">
                    Berdasarkan Kategori
                </button>
            </div>

            <!-- Banner Peringatan Kapasitas -->
            <div id="capacity-warning-banner" class="hidden bg-amber-50 border border-amber-200 rounded-xl p-3 flex items-start gap-2.5" role="alert">
                <svg class="w-4 h-4 text-amber-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="space-y-1.5 text-xs text-amber-800 leading-snug flex-1">
                    <p id="capacity-warning-text" class="font-medium"></p>
                    <button id="switch-larger-template-btn" type="button" class="hidden inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-amber-900 text-[11px] font-bold hover:bg-amber-50">
                        <span>Pindah ke Template Lebih Besar</span>
                    </button>
                </div>
            </div>

            <!-- Panel Mode A: Pilih Produk Individual -->
            <div id="individual-product-panel" class="hidden space-y-2.5">
                <div class="relative">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input id="product-search-input" type="text" placeholder="Cari nama produk..." class="w-full h-10 pl-9 pr-8 bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] focus:outline-none rounded-xl text-xs text-gray-900 placeholder:text-gray-400 transition-colors" />
                    <button id="clear-search-btn" type="button" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 p-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div id="product-list-container" class="max-h-[268px] overflow-y-auto divide-y divide-gray-100 border border-gray-100 rounded-xl bg-gray-50/50">
                    <!-- Dirender dinamis oleh JS -->
                </div>
            </div>

            <!-- Panel Mode B: Berdasarkan Kategori -->
            <div id="category-product-panel" class="space-y-2.5">
                <p class="text-xs text-gray-500">
                    Pilih kategori untuk otomatis menyertakan semua produk di dalamnya:
                </p>
                <div id="category-list-container" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <!-- Dirender dinamis oleh JS -->
                </div>
            </div>
        </section>

        <!-- LANGKAH 3: INFORMASI PROMOSI -->
        <section class="bg-white rounded-2xl shadow-xs border border-gray-100 p-4 space-y-3">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-[#173628] text-white text-[11px] font-bold flex items-center justify-center">3</span>
                <h2 class="text-sm font-bold text-gray-900">Informasi Promosi</h2>
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between">
                    <label for="promo-title-input" class="text-xs font-semibold text-gray-800">
                        Judul Promosi <span class="text-red-600">*</span>
                    </label>
                    <span id="title-char-count" class="text-[11px] font-mono tabular-nums text-gray-400">21/48</span>
                </div>
                <input id="promo-title-input" type="text" maxlength="48" value="Promo Berkah Ramadan!" placeholder="Contoh: Promo Berkah Ramadan!" class="w-full h-10 px-3 bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] focus:outline-none rounded-xl text-xs font-semibold text-gray-900 transition-colors" />
                <p id="title-error-msg" class="hidden text-[11px] text-red-600 font-medium">Judul promosi wajib diisi.</p>
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between">
                    <label for="promo-desc-input" class="text-xs font-semibold text-gray-800">Deskripsi Promosi</label>
                    <span id="desc-char-count" class="text-[11px] font-mono tabular-nums text-gray-400">74/120</span>
                </div>
                <textarea id="promo-desc-input" rows="2" maxlength="120" placeholder="Belanja hemat kebutuhan pokok..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] focus:outline-none rounded-xl text-xs text-gray-900 resize-none transition-colors">Belanja hemat kebutuhan pokok menyambut bulan suci hanya di {{ config('app.name') }}.</textarea>
            </div>
        </section>
        </div>

        <!-- LANGKAH 4: PRATINJAU POSTER -->
        <section class="lg:col-span-5 lg:sticky lg:top-6 bg-white rounded-2xl shadow-xs border border-gray-100 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#173628]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <h2 class="text-sm font-bold text-gray-900">Pratinjau Poster</h2>
                </div>
                <span id="poster-size-label" class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-mono font-semibold text-gray-600">
                    A4 • Portrait
                </span>
            </div>

            <!-- Canvas Container -->
            <div class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 flex flex-col items-center">
                <div class="w-full max-w-[340px] aspect-[210/297] rounded-xl overflow-hidden shadow-lg bg-white relative">
                    <canvas id="poster-canvas" width="1080" height="1528" class="w-full h-full block object-contain"></canvas>
                </div>
                <p class="mt-2 text-[11px] text-gray-400 text-center">
                    Tata letak produk mengikuti template A4 yang dipilih.
                </p>
            </div>

            <div id="generate-error-box" class="hidden bg-red-50 border border-red-200 rounded-xl px-3 py-2 text-xs text-red-700 font-medium">
                <span id="generate-error-text"></span>
            </div>

            <button id="generate-poster-btn" type="button" class="w-full h-11 rounded-xl bg-[#173628] hover:bg-[#122b20] active:scale-[0.99] disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-xs font-bold flex items-center justify-center gap-2 shadow-xs transition-all">
                <svg class="w-4 h-4 stroke-[2.2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span id="generate-btn-text">Generate &amp; Unduh Poster (PNG)</span>
            </button>
        </section>
        </div>
    </div>

    @push('scripts')
        @include('promosi.promosi', ['categories' => $categories ?? [], 'products' => $products ?? []])
    @endpush
</x-app-layout>
