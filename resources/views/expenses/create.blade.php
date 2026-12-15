<x-app-layout :title="'Catat Baru - '.config('app.name')" active="lainnya">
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

            <h1 class="text-sm font-bold tracking-tight text-gray-900">Catat Baru</h1>
        </div>
    </header>

    <div x-data="{
        type: @js($initialType),
        recordedAt: '{{ now()->format('Y-m-d') }}',
        sourceAccount: 'Kas Laci Toko',
        category: @js($initialType === 'pengeluaran' ? 'Listrik & Air' : 'Tambah Modal'),
        amount: 0,
        notes: '',

        modalCategories: ['Modal Awal', 'Tambah Modal', 'Lainnya'],
        expenseCategories: ['Listrik & Air', 'Operasional/Kemasan', 'Lainnya'],

        switchType(newType) {
            this.type = newType;
            this.category = newType === 'modal' ? 'Tambah Modal' : 'Listrik & Air';
        },

        get currentCategories() {
            return this.type === 'modal' ? this.modalCategories : this.expenseCategories;
        },

        addPreset(val) {
            this.amount = (Number(this.amount) || 0) + val;
        }
    }" class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-5xl mx-auto">

        <form action="{{ route('expenses.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
            @csrf

            <!-- Card 1: Jenis & Informasi Transaksi -->
            <div class="lg:col-span-6 bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-4">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/>
                        <line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/>
                        <line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/>
                        <line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>
                    </svg>
                    <h2 class="text-xs font-bold text-gray-900">Jenis &amp; Informasi Transaksi</h2>
                </div>

                <!-- Segmented Toggle: Modal Masuk | Pengeluaran -->
                <div class="grid grid-cols-2 gap-1.5 bg-gray-100 p-1 rounded-xl">
                    <button type="button"
                            @click="switchType('modal')"
                            :class="type === 'modal' ? 'bg-[#173628] text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="py-2.5 rounded-lg text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 7 7 17"/><path d="M17 17H7V7"/>
                        </svg>
                        <span>Modal Masuk</span>
                    </button>
                    <button type="button"
                            @click="switchType('pengeluaran')"
                            :class="type === 'pengeluaran' ? 'bg-[#173628] text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="py-2.5 rounded-lg text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M7 17 17 7"/><path d="M7 7h10v10"/>
                        </svg>
                        <span>Pengeluaran</span>
                    </button>
                    <input type="hidden" name="type" :value="type">
                </div>

                <!-- Tanggal & Sumber Dana -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Tanggal Transaksi</label>
                        <input type="date" name="recorded_at" x-model="recordedAt" required
                               class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-900 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Sumber Dana</label>
                        <select name="source_account" x-model="sourceAccount"
                                class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3 py-2.5 text-xs font-semibold text-gray-900 outline-none">
                            <option value="Kas Laci Toko">Kas Laci Toko</option>
                            <option value="Rekening Bank">Rekening Bank</option>
                            <option value="QRIS / E-Wallet">QRIS / E-Wallet</option>
                            <option value="Kas Pribadi">Kas Pribadi</option>
                        </select>
                    </div>
                </div>

                <!-- Pilih Kategori -->
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-medium text-gray-500">Pilih Kategori</label>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="cat in currentCategories" :key="cat">
                            <button type="button"
                                    @click="category = cat"
                                    :class="category === cat
                                        ? 'border-[#173628] bg-emerald-50/40 text-[#173628] font-bold'
                                        : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 font-medium'"
                                    class="text-xs px-3.5 py-2 rounded-xl border transition cursor-pointer"
                                    x-text="cat"></button>
                        </template>
                    </div>
                    <input type="hidden" name="category" :value="category">
                </div>
            </div>

            <div class="lg:col-span-6 space-y-4">
            <!-- Card 2: Nominal & Catatan -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-gray-900">Nominal &amp; Catatan</h2>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                          :class="type === 'modal' ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-600'"
                          x-text="type === 'modal' ? '+ Saldo Modal' : '- Saldo Modal'"></span>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-gray-500 mb-1">
                        Nominal Transaksi (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <div class="bg-gray-50 border border-gray-200 focus-within:bg-white focus-within:border-[#173628] rounded-xl px-3.5 py-2.5 flex items-center gap-2 transition">
                        <span class="text-sm font-semibold text-gray-400">Rp</span>
                        <input type="number" name="amount" x-model.number="amount" min="100" required placeholder="0"
                               class="w-full bg-transparent text-lg font-extrabold text-gray-900 outline-none tabular-nums">
                    </div>
                    @error('amount')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tombol Preset Nominal (+Rp 50rb, 100rb, 500rb, 1jt) -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="addPreset(50000)"
                            class="bg-gray-50 hover:bg-gray-100 border border-gray-200/80 text-gray-700 text-xs font-semibold py-2 rounded-xl transition cursor-pointer">
                        +Rp 50.000
                    </button>
                    <button type="button" @click="addPreset(100000)"
                            class="bg-gray-50 hover:bg-gray-100 border border-gray-200/80 text-gray-700 text-xs font-semibold py-2 rounded-xl transition cursor-pointer">
                        +Rp 100.000
                    </button>
                    <button type="button" @click="addPreset(500000)"
                            class="bg-gray-50 hover:bg-gray-100 border border-gray-200/80 text-gray-700 text-xs font-semibold py-2 rounded-xl transition cursor-pointer">
                        +Rp 500.000
                    </button>
                    <button type="button" @click="addPreset(1000000)"
                            class="bg-gray-50 hover:bg-gray-100 border border-gray-200/80 text-gray-700 text-xs font-semibold py-2 rounded-xl transition cursor-pointer">
                        +Rp 1.000.000
                    </button>
                </div>

                <!-- Catatan / Keterangan -->
                <div>
                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Catatan / Keterangan</label>
                    <textarea name="notes" x-model="notes" rows="3"
                              placeholder="Contoh: Bayar tagihan token listrik warung bulan ini..."
                              class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs text-gray-900 outline-none"></textarea>
                </div>
            </div>

            <!-- Tombol Submit -->
            <button type="submit"
                    class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
                </svg>
                <span>Simpan Catatan Keuangan</span>
            </button>
            </div>
        </form>

    </div>
</x-app-layout>
