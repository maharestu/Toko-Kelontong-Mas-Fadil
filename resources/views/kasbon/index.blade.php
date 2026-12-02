<x-app-layout :title="'Kasbon - '.config('app.name')" active="kasbon">
    <div class="p-4 sm:p-5 space-y-4">

        <!-- 1. Header Kasbon -->
        <div class="flex items-start justify-between gap-3 pt-0.5">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Kasbon</h1>
                <p class="text-xs text-gray-500 font-medium mt-0.5">Catatan utang pelanggan</p>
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

        <!-- 2. Hero Summary Card (Dark Green Project Signature) -->
        <div class="bg-[#173628] text-white rounded-2xl p-4 sm:p-5 shadow-[0_2px_10px_rgba(18,59,40,0.18)] space-y-3">
            <span class="text-[10px] font-bold text-emerald-200/80 uppercase tracking-wider block">
                TOTAL KASBON BELUM LUNAS
            </span>

            <div class="flex items-baseline gap-1.5">
                <span class="text-sm font-semibold text-emerald-200/80">Rp</span>
                <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ number_format($totalUnpaidKasbon, 0, ',', '.') }}
                </span>
            </div>

            <div class="flex items-center gap-2 flex-wrap pt-0.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-white border border-white/15">
                    {{ $unpaidCustomersCount }} pelanggan
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold {{ $overdueCustomersCount > 0 ? 'bg-amber-200 text-amber-950' : 'bg-white/10 text-emerald-100 border border-white/15' }}">
                    {{ $overdueCustomersCount }} jatuh tempo
                </span>
            </div>
        </div>

        <!-- 3. Search Bar -->
        <form action="{{ route('kasbon.index') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama pelanggan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 sm:py-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)] transition-all font-medium"
            >
            @if ($search !== '')
                <a
                    href="{{ route('kasbon.index', $filter !== 'all' ? ['filter' => $filter] : []) }}"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
                    aria-label="Hapus pencarian"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </a>
            @endif
        </form>

        <!-- 4. Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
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
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer {{ $isActive ? 'bg-[#173628] text-white shadow-xs font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- 5. Subheader -->
        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
            <span>DAFTAR KASBON &bull; <span class="text-gray-600">{{ $entries->count() }}</span> Tampil</span>
            <span class="normal-case font-semibold text-gray-500">Urutan: Jatuh Tempo</span>
        </div>

        <!-- 6. Daftar Kartu Kasbon -->
        <div class="space-y-3">
            @forelse ($entries as $entry)
                @php
                    $avatarClasses = match ($entry['status']) {
                        'overdue' => 'bg-rose-50 text-rose-700 border-rose-100',
                        'paid' => 'bg-emerald-50 text-[#173628] border-emerald-100',
                        default => 'bg-amber-50 text-amber-800 border-amber-100',
                    };
                    $amountColorClasses = match ($entry['status']) {
                        'overdue' => 'text-rose-700',
                        'paid' => 'text-emerald-700',
                        default => 'text-gray-900',
                    };
                    $dueColorClasses = match ($entry['status']) {
                        'overdue' => 'text-rose-700 font-semibold',
                        'paid' => 'text-emerald-700',
                        default => 'text-gray-600',
                    };
                @endphp

                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
                    <!-- Baris Atas: Inisial, Nama & Nota, Sisa Utang -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full font-bold text-xs flex items-center justify-center shrink-0 border {{ $avatarClasses }}">
                                {{ $entry['initials'] }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-gray-900 truncate">{{ $entry['customer_name'] }}</h3>
                                <p class="text-[11px] text-gray-400 mt-0.5 truncate">
                                    {{ $entry['status'] === 'paid' ? $entry['since_label'] : ($entry['since_label'].' • '.$entry['notes_count'].' nota') }}
                                </p>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="text-[10px] text-gray-400 block leading-tight">
                                {{ $entry['status'] === 'paid' ? 'Total Lunas' : 'Sisa Utang' }}
                            </span>
                            <span class="text-sm font-extrabold tabular-nums {{ $amountColorClasses }}">
                                Rp {{ number_format($entry['status'] === 'paid' ? $entry['total_original'] : $entry['remaining_debt'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Baris Bawah: Status Tempo & Tombol Aksi -->
                    <div class="pt-2.5 border-t border-gray-50 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0 text-[11px] font-medium {{ $dueColorClasses }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span class="truncate">{{ $entry['due_label'] }}</span>
                        </div>

                        @if ($entry['status'] !== 'paid')
                            <button
                                type="button"
                                onclick="openKasbonDrawer('payment-drawer-{{ $entry['group_key'] }}')"
                                class="bg-[#173628] hover:bg-[#10271c] active:scale-95 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0 shadow-2xs"
                            >
                                Catat Pembayaran
                            </button>
                        @else
                            <button
                                type="button"
                                onclick="openKasbonDrawer('history-drawer-{{ $entry['group_key'] }}')"
                                class="bg-emerald-50 hover:bg-emerald-100 text-[#173628] border border-emerald-200/70 text-xs font-semibold px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0"
                            >
                                Riwayat Lunas
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <!-- Empty State -->
                <div class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2">
                    <p class="text-sm font-bold text-gray-700">Tidak ada data kasbon</p>
                    <p class="text-xs text-gray-400">Belum ada catatan kasbon yang cocok dengan filter ini.</p>
                    <a href="{{ route('kasbon.index') }}" class="mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                        Tampilkan Semua
                    </a>
                </div>
            @endforelse
        </div>

        <!-- Drawers per Entry -->
        @foreach ($entries as $entry)
            @if ($entry['status'] !== 'paid')
                <!-- Drawer Catat Pembayaran Kasbon -->
                <div id="payment-drawer-{{ $entry['group_key'] }}" class="js-kasbon-drawer js-payment-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
                    <div onclick="closeKasbonDrawer('payment-drawer-{{ $entry['group_key'] }}')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

                    <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
                        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Catat Pembayaran Kasbon</h3>
                                <p class="text-[11px] text-gray-400">{{ $entry['customer_name'] }}</p>
                            </div>
                            <button type="button" onclick="closeKasbonDrawer('payment-drawer-{{ $entry['group_key'] }}')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </button>
                        </div>

                        <form action="{{ route('kasbon.payments.store') }}" method="POST" class="p-4 overflow-y-auto no-scrollbar space-y-4">
                            @csrf

                            <!-- Total Sisa Utang Banner -->
                            <div class="bg-[#173628] text-white rounded-2xl p-4 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] font-bold text-emerald-200/80 uppercase block">Total Sisa Utang Dipilih</span>
                                    <span class="js-selected-total text-xl font-black tabular-nums">Rp {{ number_format($entry['remaining_debt'], 0, ',', '.') }}</span>
                                </div>
                                <span class="js-selected-count px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10">
                                    {{ count($entry['notes']) }} nota
                                </span>
                            </div>

                            <!-- Pilih Nota Belum Lunas -->
                            <div class="space-y-1.5">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">NOTA BELUM LUNAS</span>
                                <div class="bg-gray-50 border border-gray-100 rounded-2xl divide-y divide-gray-100 max-h-40 overflow-y-auto">
                                    @foreach ($entry['notes'] as $note)
                                        <label class="p-3 flex items-center justify-between gap-2 cursor-pointer hover:bg-white transition">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <input type="checkbox"
                                                       name="sale_ids[]"
                                                       value="{{ $note['id'] }}"
                                                       data-debt="{{ (float) $note['remaining_debt'] }}"
                                                       checked
                                                       class="js-sale-checkbox w-4 h-4 rounded text-[#173628] focus:ring-[#173628]">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-bold text-gray-900">{{ $note['nota_code'] }} &bull; {{ $note['date_label'] }}</p>
                                                    <p class="text-[10px] text-gray-400 truncate">{{ $note['items_summary'] }}</p>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="text-xs font-extrabold tabular-nums {{ $note['is_overdue'] ? 'text-rose-700' : 'text-gray-900' }}">
                                                    Rp {{ number_format($note['remaining_debt'], 0, ',', '.') }}
                                                </span>
                                                <span class="block text-[9px] {{ $note['is_overdue'] ? 'text-rose-600 font-semibold' : 'text-gray-400' }}">
                                                    {{ $note['due_label'] }}
                                                </span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Nominal Bayar -->
                            <div class="space-y-2">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">NOMINAL PEMBAYARAN (RP)</label>

                                <!-- Pilihan Bayar Lunas & Cicil -->
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            data-option="lunas"
                                            class="js-pay-option-btn text-xs px-4 py-2 rounded-xl border transition cursor-pointer bg-emerald-50 text-[#173628] border-emerald-300 font-bold shadow-xs">
                                        Bayar Lunas
                                    </button>
                                    <button type="button"
                                            data-option="cicil"
                                            class="js-pay-option-btn text-xs px-4 py-2 rounded-xl border transition cursor-pointer bg-white text-gray-600 border-gray-200 hover:bg-gray-50 font-medium">
                                        Cicil
                                    </button>
                                </div>

                                <input type="number"
                                       name="amount"
                                       value="{{ (int) round($entry['remaining_debt']) }}"
                                       min="1"
                                       max="{{ (int) round($entry['remaining_debt']) }}"
                                       required
                                       placeholder="Nominal pelunasan"
                                       class="js-pay-amount-input w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-base font-black text-gray-900 outline-none tabular-nums">

                                <div class="js-remaining-after-wrap hidden text-[11px] text-gray-500 font-medium px-0.5">
                                    Sisa utang setelah dicicil: <strong class="js-remaining-after-text text-gray-900 tabular-nums">Rp 0</strong>
                                </div>
                            </div>

                            <!-- Metode Pembayaran -->
                            <div class="space-y-1.5">
                                <span class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">METODE PEMBAYARAN</span>
                                <div class="grid grid-cols-3 gap-2">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="payment_method" value="cash" checked class="sr-only js-pay-method-radio">
                                        <div class="js-pay-method-pill py-2 rounded-xl text-center text-xs font-bold transition bg-[#173628] text-white">Tunai</div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="payment_method" value="qris" class="sr-only js-pay-method-radio">
                                        <div class="js-pay-method-pill py-2 rounded-xl text-center text-xs font-bold transition bg-gray-100 text-gray-700">QRIS</div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="payment_method" value="transfer" class="sr-only js-pay-method-radio">
                                        <div class="js-pay-method-pill py-2 rounded-xl text-center text-xs font-bold transition bg-gray-100 text-gray-700">Transfer</div>
                                    </label>
                                </div>
                            </div>

                            <!-- Waktu Pembayaran -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Waktu Pembayaran</label>
                                    <span class="text-[10px] text-emerald-700 font-semibold">WIB</span>
                                </div>
                                <input type="datetime-local" name="paid_at" value="{{ $defaultRecordedAt }}"
                                       class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none">
                            </div>

                            <!-- Catatan -->
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                                <input type="text" name="notes" placeholder="Contoh: Cicilan ke-2 atau pelunasan..."
                                       class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2 text-xs text-gray-900 outline-none">
                            </div>

                            @if (! empty($entry['payments_history']))
                                <!-- Riwayat Cicilan Terakhir -->
                                <div class="space-y-1.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Riwayat Cicilan Sebelumnya</span>
                                    <div class="bg-gray-50 border border-gray-100 rounded-2xl divide-y divide-gray-100">
                                        @foreach ($entry['payments_history'] as $pm)
                                            <div class="p-2.5 flex items-center justify-between text-[11px]">
                                                <div>
                                                    <p class="font-semibold text-gray-800">{{ $pm['method'] }} &bull; {{ $pm['paid_at'] }}</p>
                                                    <p class="text-[10px] text-gray-400">{{ $pm['notes'] ?: 'Pembayaran kasbon' }}</p>
                                                </div>
                                                <span class="font-bold text-emerald-700 tabular-nums">Rp {{ number_format($pm['amount'], 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <button type="submit"
                                    class="js-pay-submit-btn w-full bg-[#173628] hover:bg-[#10271c] disabled:opacity-50 text-white font-bold text-sm py-3.5 rounded-2xl shadow-md transition cursor-pointer">
                                Simpan Pelunasan Kasbon
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <!-- Drawer Riwayat Lunas -->
                <div id="history-drawer-{{ $entry['group_key'] }}" class="js-kasbon-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
                    <div onclick="closeKasbonDrawer('history-drawer-{{ $entry['group_key'] }}')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>
                    <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[80vh] flex flex-col overflow-hidden">
                        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">{{ $entry['customer_name'] }}</h3>
                                <p class="text-[11px] text-emerald-700 font-semibold">{{ $entry['due_label'] }}</p>
                            </div>
                            <button type="button" onclick="closeKasbonDrawer('history-drawer-{{ $entry['group_key'] }}')" class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </button>
                        </div>
                        <div class="p-4 overflow-y-auto no-scrollbar space-y-3">
                            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-3.5 flex items-center justify-between">
                                <span class="text-xs font-semibold text-emerald-800">Total Dilunasi</span>
                                <span class="text-base font-extrabold text-[#173628] tabular-nums">Rp {{ number_format($entry['total_original'], 0, ',', '.') }}</span>
                            </div>
                            <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                                @foreach ($entry['payments_history'] as $pm)
                                    <div class="p-3 flex items-center justify-between text-xs">
                                        <div>
                                            <p class="font-bold text-gray-900">{{ $pm['method'] }}</p>
                                            <p class="text-[10px] text-gray-400">{{ $pm['paid_at'] }}</p>
                                        </div>
                                        <span class="font-bold text-emerald-700 tabular-nums">Rp {{ number_format($pm['amount'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

        <!-- Drawer + Catat Kasbon Baru -->
        <div id="record-kasbon-modal" class="js-kasbon-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
            <div onclick="closeKasbonDrawer('record-kasbon-modal')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-x-0 bottom-0 max-w-[500px] mx-auto bg-white rounded-t-3xl shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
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

                    <form action="{{ route('kasbon.store') }}" method="POST" class="space-y-3.5 border-t border-gray-100 pt-3">
                        @csrf
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">ATAU CATAT NOMINAL LANGSUNG</span>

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

                        <button type="submit" class="w-full bg-[#173628] hover:bg-[#10271c] text-white font-bold text-sm py-3 rounded-xl shadow-xs transition cursor-pointer">
                            Simpan Catatan Kasbon
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            function openKasbonDrawer(id) {
                const el = document.getElementById(id);
                if (el) el.classList.remove('hidden');
            }

            function closeKasbonDrawer(id) {
                const el = document.getElementById(id);
                if (el) el.classList.add('hidden');
            }

            function formatKasbonRupiah(amount) {
                return new Intl.NumberFormat('id-ID').format(Math.max(0, Number(amount) || 0));
            }

            function setKasbonRecordDueDays(days) {
                const input = document.getElementById('record_kasbon_due_date');
                if (!input) return;
                const d = new Date();
                d.setDate(d.getDate() + days);
                input.value = d.toISOString().slice(0, 10);
            }

            function refreshPaymentDrawer(drawer, mode = null) {
                const checkboxes = Array.from(drawer.querySelectorAll('.js-sale-checkbox'));
                const checkedBoxes = checkboxes.filter((cb) => cb.checked);
                const selectedTotal = checkedBoxes.reduce((sum, cb) => sum + (parseFloat(cb.dataset.debt) || 0), 0);
                const roundedTotal = Math.round(selectedTotal);

                const totalEl = drawer.querySelector('.js-selected-total');
                const countEl = drawer.querySelector('.js-selected-count');
                const amountInput = drawer.querySelector('.js-pay-amount-input');
                const remainingWrap = drawer.querySelector('.js-remaining-after-wrap');
                const remainingText = drawer.querySelector('.js-remaining-after-text');
                const submitBtn = drawer.querySelector('.js-pay-submit-btn');

                if (totalEl) totalEl.textContent = 'Rp ' + formatKasbonRupiah(selectedTotal);
                if (countEl) countEl.textContent = `${checkedBoxes.length} nota`;
                if (amountInput) {
                    amountInput.max = String(roundedTotal);
                    if (mode === 'lunas') {
                        amountInput.value = String(roundedTotal);
                        amountInput.placeholder = 'Nominal pelunasan';
                    } else if (mode === 'cicil') {
                        if (Number(amountInput.value) >= roundedTotal) {
                            amountInput.value = '';
                        }
                        amountInput.placeholder = 'Ketik nominal cicilan...';
                        amountInput.focus();
                    } else if (Number(amountInput.value) > roundedTotal) {
                        amountInput.value = String(roundedTotal);
                    }
                }

                const currentAmount = Number(amountInput ? amountInput.value : 0);
                const activeOption = mode || (currentAmount >= roundedTotal ? 'lunas' : 'cicil');

                drawer.querySelectorAll('.js-pay-option-btn').forEach((btn) => {
                    const isActive = btn.dataset.option === activeOption;
                    btn.className = 'js-pay-option-btn text-xs px-4 py-2 rounded-xl border transition cursor-pointer ' + (
                        isActive
                            ? 'bg-emerald-50 text-[#173628] border-emerald-300 font-bold shadow-xs'
                            : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 font-medium'
                    );
                });

                if (remainingWrap && remainingText) {
                    const showRemaining = activeOption === 'cicil' && currentAmount > 0 && currentAmount < roundedTotal;
                    remainingWrap.classList.toggle('hidden', !showRemaining);
                    remainingText.textContent = 'Rp ' + formatKasbonRupiah(roundedTotal - currentAmount);
                }

                if (submitBtn) {
                    submitBtn.disabled = !currentAmount || currentAmount <= 0 || currentAmount > roundedTotal;
                    submitBtn.textContent = (activeOption === 'lunas' || currentAmount >= roundedTotal)
                        ? 'Simpan Pelunasan Kasbon'
                        : 'Simpan Pembayaran Cicil';
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('.js-payment-drawer').forEach((drawer) => {
                    drawer.querySelectorAll('.js-sale-checkbox').forEach((cb) => {
                        cb.addEventListener('change', (e) => {
                            const checked = drawer.querySelectorAll('.js-sale-checkbox:checked');
                            if (checked.length === 0) {
                                e.target.checked = true;
                                return;
                            }
                            const isLunasBtnActive = drawer.querySelector('.js-pay-option-btn[data-option="lunas"]')?.classList.contains('font-bold');
                            refreshPaymentDrawer(drawer, isLunasBtnActive ? 'lunas' : null);
                        });
                    });

                    drawer.querySelectorAll('.js-pay-option-btn').forEach((btn) => {
                        btn.addEventListener('click', () => refreshPaymentDrawer(drawer, btn.dataset.option));
                    });

                    const amountInput = drawer.querySelector('.js-pay-amount-input');
                    if (amountInput) {
                        amountInput.addEventListener('input', () => refreshPaymentDrawer(drawer));
                    }

                    drawer.querySelectorAll('.js-pay-method-radio').forEach((radio) => {
                        radio.addEventListener('change', () => {
                            drawer.querySelectorAll('.js-pay-method-radio').forEach((item) => {
                                const pill = item.parentElement?.querySelector('.js-pay-method-pill');
                                if (!pill) return;
                                pill.className = 'js-pay-method-pill py-2 rounded-xl text-center text-xs font-bold transition ' + (
                                    item.checked ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'
                                );
                            });
                        });
                    });
                });

                document.querySelectorAll('.js-record-cust-radio').forEach((radio) => {
                    radio.addEventListener('change', () => {
                        const regWrap = document.getElementById('record-cust-registered-wrap');
                        const umumWrap = document.getElementById('record-cust-umum-wrap');
                        if (regWrap) regWrap.classList.toggle('hidden', radio.value !== 'registered');
                        if (umumWrap) umumWrap.classList.toggle('hidden', radio.value !== 'umum');

                        document.querySelectorAll('.js-record-cust-radio').forEach((item) => {
                            const pill = item.parentElement?.querySelector('.js-record-cust-pill');
                            if (!pill) return;
                            pill.className = 'js-record-cust-pill py-2 rounded-xl text-center text-xs font-bold transition ' + (
                                item.checked ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'
                            );
                        });
                    });
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        document.querySelectorAll('.js-kasbon-drawer').forEach((el) => el.classList.add('hidden'));
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
