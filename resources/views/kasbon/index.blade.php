<x-app-layout :title="'Kasbon - '.config('app.name')" active="kasbon">
    <div
        id="kasir-kasbon-page"
        data-page="kasir-kasbon"
        data-index-url="{{ route('kasbon.index') }}"
        data-filter="{{ $filter }}"
        data-server-filtered="{{ ($search !== '' || $filter !== 'all') ? '1' : '0' }}"
        class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-5"
    >

        <!-- 1. Header Kasbon -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900"> Kelola Kasbon</h1>
            </div>
            <button
                type="button"
                onclick="openKasbonDrawer('record-kasbon-modal')"
                class="bg-[#173628] hover:bg-[#10271c] active:scale-[0.98] text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-[2.5]" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Catat</span>
            </button>
        </div>

        <!-- 3. Search Bar -->
        <form id="kasbon-search-form" action="{{ route('kasbon.index') }}" method="GET" class="relative">
            <input type="hidden" id="kasbon-search-filter-hidden" name="filter" value="{{ $filter !== 'all' ? $filter : '' }}">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                id="kasbon-search-input"
                name="search"
                value="{{ $search }}"
                autocomplete="off"
                placeholder="Cari nama pelanggan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
            >
            <a
                id="kasbon-search-clear"
                href="{{ route('kasbon.index', $filter !== 'all' ? ['filter' => $filter] : []) }}"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer {{ $search !== '' ? '' : 'hidden' }}"
                aria-label="Hapus pencarian"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </a>
        </form>

        <!-- 4. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto md:flex-wrap md:overflow-visible no-scrollbar py-0.5">
            @php
                $kasbonFilters = [
                    'all' => 'Semua',
                    'unpaid' => 'Belum Lunas',
                    'overdue' => 'Jatuh Tempo',
                    'paid' => 'Lunas',
                ];
            @endphp
            @foreach ($kasbonFilters as $key => $label)
                @php
                    $isActive = $filter === $key;
                    $params = array_filter([
                        'filter' => $key !== 'all' ? $key : null,
                        'search' => $search !== '' ? $search : null,
                    ]);
                @endphp
                <a href="{{ route('kasbon.index', $params) }}"
                    data-kasbon-filter="{{ $key }}"
                    class="js-kasbon-filter-chip text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer {{ $isActive ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Dynamic Region: Summary, List, Empty State & Entry Drawers -->
        <div id="kasbon-dynamic-region" class="space-y-4">
            @include('kasbon.partials.content')
        </div>

        <!-- Drawer + Catat Kasbon Baru -->
        <div id="record-kasbon-modal" class="js-kasbon-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
            <div onclick="closeKasbonDrawer('record-kasbon-modal')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
                <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[88vh] md:max-h-[85vh] flex flex-col overflow-hidden">
                <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Catat Kasbon Baru</h3>
                        <p class="text-[11px] text-gray-400">Buat catatan utang baru atau belanja lewat kasir</p>
                    </div>
                    <button type="button" onclick="closeKasbonDrawer('record-kasbon-modal')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                    <a href="{{ route('cashier.index', ['payment' => 'kredit']) }}"
                       class="w-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/70 rounded-2xl p-3.5 flex items-center justify-between gap-2 transition">
                        <div>
                            <p class="text-xs font-bold text-[#173628]">Pilih Barang dari Katalog Kasir</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5">Otomatis potong stok &amp; catat sebagai kasbon</p>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                        </svg>
                    </a>

                    <form id="record-kasbon-form" action="{{ route('kasbon.store') }}" method="POST" class="space-y-3.5 border-t border-gray-100 pt-3">
                        @csrf
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">ATAU CATAT NOMINAL LANGSUNG</span>

                        <div class="js-kasbon-form-error hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium"></div>

                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="customer_type" value="registered" checked class="sr-only js-record-cust-radio">
                                <div class="js-record-cust-pill py-2 rounded-xl text-center text-xs font-bold transition bg-[#173628] text-white">Pelanggan Terdaftar</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="customer_type" value="umum" class="sr-only js-record-cust-radio">
                                <div class="js-record-cust-pill py-2 rounded-xl text-center text-xs font-bold transition bg-gray-100 text-gray-700">Nama Baru / Umum</div>
                            </label>
                        </div>

                        <div id="record-cust-registered-wrap">
                            <select name="customer_id"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                                <option value="">-- Pilih Pelanggan --</option>
                                @foreach ($customers as $cust)
                                    <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->phone ? ' ('.$cust->phone.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="record-cust-umum-wrap" class="hidden">
                            <input type="text" name="customer_name" placeholder="Nama pelanggan..."
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Nominal Utang (Rp) *</label>
                            <input type="number" name="amount" min="100" required placeholder="Contoh: 50000"
                                   class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-sm font-bold text-gray-900 outline-none tabular-nums">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Waktu Transaksi Kasbon</label>
                                <span class="text-[10px] text-emerald-700 font-semibold">WIB</span>
                            </div>
                            <input type="datetime-local" name="recorded_at" value="{{ $defaultRecordedAt }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Jatuh Tempo (Opsional)</label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="setKasbonRecordDueDays(7)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">7 Hari</button>
                                <button type="button" onclick="setKasbonRecordDueDays(14)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">14 Hari</button>
                                <button type="button" onclick="setKasbonRecordDueDays(30)" class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 cursor-pointer">30 Hari</button>
                            </div>
                            <input type="date" id="record_kasbon_due_date" name="due_date" value="{{ $defaultDueDate }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#173628]">
                        </div>

                        <button type="submit" id="record-kasbon-submit-btn" class="w-full bg-[#173628] hover:bg-[#10271c] disabled:opacity-60 text-white font-bold text-sm py-3 rounded-xl shadow-xs transition cursor-pointer">
                            Simpan Catatan Kasbon
                        </button>
                    </form>
                </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
