<!-- Subheader -->
<div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
    <span class="text-gray-600">{{ $transactions->total() }} Nota Tercatat</span>
</div>

<!-- List Nota -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 sm:gap-3">
    @forelse ($transactions as $trx)
        @php
            $badgeClasses = match ($trx['badge_label']) {
                'JATUH TEMPO' => 'bg-rose-50 text-rose-700 border-rose-100',
                'KASBON' => 'bg-amber-50 text-amber-800 border-amber-200/70',
                default => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            };
        @endphp
        <button type="button" onclick="openSaleDetailDrawer({{ $trx['id'] }})"
            class="w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] flex items-center justify-between gap-3 text-left hover:border-gray-200 transition cursor-pointer">
            <div class="min-w-0">
                <p class="text-xs sm:text-sm font-bold text-gray-900 truncate">{{ $trx['customer_display'] }}</p>
                <p class="text-[11px] text-gray-400 mt-0.5">{{ $trx['nota_code'] }} &bull; {{ $trx['time_label'] }}</p>
            </div>
            <div class="text-right shrink-0 space-y-1">
                <p class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums">Rp {{ number_format($trx['total_amount'], 0, ',', '.') }}</p>
                <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $badgeClasses }}">
                    {{ $trx['badge_label'] }}
                </span>
            </div>
        </button>
    @empty
        <div class="md:col-span-2 xl:col-span-3 bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1">
            <p class="text-sm font-bold text-gray-700">Tidak ada nota ditemukan</p>
            <p class="text-xs text-gray-400">Belum ada transaksi yang sesuai pencarian atau filter ini.</p>
        </div>
    @endforelse
</div>

@if ($transactions->hasPages())
    <div id="history-pagination-wrap" class="pt-1">
        {{ $transactions->links() }}
    </div>
@endif

<!-- Drawer Detail Nota -->
@include('cashier.partials.sale-detail-drawer', ['transactions' => $transactions])
