<x-app-layout :title="'Detail Transaksi - '.config('app.name')" active="lainnya">
    <!-- Sticky Top Header -->
    <header class="h-[58px] bg-white/95 backdrop-blur-md border-b border-gray-100 px-4 lg:px-8 sticky top-0 z-20">
        <div class="max-w-5xl mx-auto w-full h-full flex items-center justify-between">
            <a href="{{ route('expenses.index') }}" class="flex items-center gap-1.5 text-[#173628] hover:text-[#10271c] text-xs sm:text-sm font-semibold py-2 pr-2 -ml-1 rounded-lg transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M19 12H5"/>
                </svg>
                <span>Modal &amp; Pengeluaran</span>
            </a>

            <h1 class="text-sm font-bold tracking-tight text-gray-900">Detail Transaksi</h1>
        </div>
    </header>

    <div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-5xl mx-auto space-y-4 lg:space-y-6">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
        <div class="lg:col-span-7 space-y-4">
        <!-- 1. Card Info Utama Transaksi -->
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-extrabold text-gray-900 tracking-tight">{{ $entry->transactionCode() }}</h2>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $entry->isModal() ? 'bg-emerald-50 text-emerald-800 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100' }}">
                    {{ $entry->isModal() ? 'Modal Masuk' : 'Pengeluaran' }}
                </span>
            </div>

            <div class="pt-3 border-t border-gray-100 grid grid-cols-2 gap-3 text-xs">
                <div>
                    <p class="text-[11px] text-gray-400">Tanggal &amp; Waktu</p>
                    <p class="font-bold text-gray-900 mt-0.5">
                        {{ ($entry->recorded_at ?? $entry->created_at)->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>
                <div>
                    <p class="text-[11px] text-gray-400">Sumber / Metode</p>
                    <p class="font-bold text-gray-900 mt-0.5">{{ $entry->source_account ?: 'Kas Laci Toko' }}</p>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] text-gray-400">Kategori Transaksi</p>
                    <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $entry->category }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600">
                    {{ $entry->user?->name ?? 'Admin' }}
                </span>
            </div>

            @if ($entry->notes)
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100 text-xs text-gray-600 leading-relaxed">
                    {{ $entry->notes }}
                </div>
            @endif
        </div>

        <!-- 2. Rincian Pos Biaya / Modal -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between px-0.5">
                <h3 class="text-xs font-bold text-gray-900">Rincian Pos Biaya / Modal</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#173628]">1 Pos</span>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-bold text-gray-900 truncate">{{ $entry->title ?: $entry->category }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $entry->category }}</p>
                </div>
                <span class="text-sm font-extrabold text-gray-900 tabular-nums shrink-0">
                    Rp {{ number_format($entry->amount, 0, ',', '.') }}
                </span>
            </div>
        </div>
        </div>

        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">
        <!-- 3. Ringkasan Transaksi -->
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
            <h3 class="text-xs font-bold text-gray-900">Ringkasan Transaksi</h3>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500">Jenis Arus Kas</span>
                    <span class="font-bold {{ $entry->isModal() ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ $entry->isModal() ? 'Masuk (Menambah Modal)' : 'Keluar (Mengurangi Modal)' }}
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-gray-500">Akun Terdampak</span>
                    <span class="font-bold text-gray-900">{{ $entry->source_account ?: 'Kas Laci Toko' }}</span>
                </div>
            </div>

            <div class="bg-[#173628] text-white rounded-xl p-3.5 flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-100/90 uppercase tracking-wider">TOTAL NOMINAL</span>
                <span class="text-base sm:text-lg font-extrabold tabular-nums">
                    Rp {{ number_format($entry->amount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- 4. Tombol Hapus -->
        <form action="{{ route('expenses.destroy', $entry) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus catatan ini?')">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="w-full bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-bold text-xs sm:text-sm py-3 rounded-2xl transition cursor-pointer">
                Hapus Catatan Transaksi
            </button>
        </form>
        </div>
        </div>

    </div>
</x-app-layout>
