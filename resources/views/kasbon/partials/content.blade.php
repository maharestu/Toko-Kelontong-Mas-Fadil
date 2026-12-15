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

<!-- 5. Subheader -->
<div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
    <span>DAFTAR KASBON &bull; <span id="kasbon-visible-count" class="text-gray-600">{{ $entries->count() }}</span> Tampil</span>
    <span class="normal-case font-semibold text-gray-500">Urutan: Jatuh Tempo</span>
</div>

<!-- 6. Daftar Kartu Kasbon -->
<div id="kasbon-cards-list" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 {{ $entries->isNotEmpty() ? '' : 'hidden' }}">
    @foreach ($entries as $entry)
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

        <div
            class="js-kasbon-entry-card bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3"
            data-status="{{ $entry['status'] }}"
            data-search-text="{{ mb_strtolower($entry['customer_name']) }}"
        >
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
    @endforeach
</div>

<!-- Empty State -->
<div id="kasbon-empty-state" class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2 {{ $entries->isEmpty() ? '' : 'hidden' }}">
    <p class="text-sm font-bold text-gray-700">Tidak ada data kasbon</p>
    <p class="text-xs text-gray-400">Belum ada catatan kasbon yang cocok dengan filter ini.</p>
    <a href="{{ route('kasbon.index') }}" class="js-kasbon-reset-btn mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
        Tampilkan Semua
    </a>
</div>

<!-- Drawers per Entry -->
@foreach ($entries as $entry)
    @if ($entry['status'] !== 'paid')
        <!-- Drawer Catat Pembayaran Kasbon -->
        <div id="payment-drawer-{{ $entry['group_key'] }}" class="js-kasbon-drawer js-payment-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
            <div onclick="closeKasbonDrawer('payment-drawer-{{ $entry['group_key'] }}')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

            <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
                <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[90vh] md:max-h-[86vh] flex flex-col overflow-hidden">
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

                <form action="{{ route('kasbon.payments.store') }}" method="POST" class="js-kasbon-payment-form p-4 overflow-y-auto no-scrollbar space-y-4">
                    @csrf

                    <div class="js-kasbon-form-error hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium"></div>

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
        </div>
    @else
        <!-- Drawer Riwayat Lunas -->
        <div id="history-drawer-{{ $entry['group_key'] }}" class="js-kasbon-drawer fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
            <div onclick="closeKasbonDrawer('history-drawer-{{ $entry['group_key'] }}')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>
            <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
                <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[80vh] md:max-h-[85vh] flex flex-col overflow-hidden">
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
        </div>
    @endif
@endforeach
