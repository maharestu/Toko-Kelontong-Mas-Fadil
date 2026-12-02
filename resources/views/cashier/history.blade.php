<x-app-layout :title="'Riwayat Nota - '.config('app.name')" active="home">
    <div class="p-4 sm:p-5 space-y-4">

        <!-- Header & Back Link -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 hover:text-black mb-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Home</span>
            </a>
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Riwayat Nota</h1>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar transaksi yang Anda layani</p>
                </div>
                <div class="text-right bg-emerald-50 border border-emerald-100 rounded-xl px-3 py-1.5 shrink-0">
                    <p class="text-[10px] text-emerald-700 font-semibold">Hari Ini ({{ $todayCount }} nota)</p>
                    <p class="text-xs font-extrabold text-[#173628] tabular-nums">Rp {{ number_format($todayTotal, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('cashier.history') }}" method="GET" class="relative">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari no. nota atau nama pelanggan..."
                class="w-full bg-white border border-gray-200/90 rounded-2xl pl-10 pr-9 py-2.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#173628]/10 focus:border-[#173628] shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            @if ($search !== '')
                <a href="{{ route('cashier.history', $filter !== 'all' ? ['filter' => $filter] : []) }}"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600" aria-label="Hapus pencarian">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </a>
            @endif
        </form>

        <!-- Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
            @php
                $historyFilters = [
                    'all' => 'Semua',
                    'today' => 'Hari Ini',
                    'direct' => 'Tunai / Non-tunai',
                    'kasbon' => 'Kasbon',
                ];
            @endphp
            @foreach ($historyFilters as $key => $label)
                @php
                    $isActive = $filter === $key;
                    $params = array_filter([
                        'filter' => $key !== 'all' ? $key : null,
                        'search' => $search !== '' ? $search : null,
                    ]);
                @endphp
                <a href="{{ route('cashier.history', $params) }}"
                    class="text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer {{ $isActive ? 'bg-[#173628] text-white font-semibold' : 'bg-white border border-gray-200/70 text-gray-600 font-medium' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Subheader -->
        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider px-0.5">
            <span>DAFTAR NOTA &bull; <span class="text-gray-600">{{ $transactions->total() }}</span> TAMPIL</span>
            <span>URUTAN: TERBARU</span>
        </div>

        <!-- List Nota -->
        <div class="space-y-2.5">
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
                <div class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-1">
                    <p class="text-sm font-bold text-gray-700">Tidak ada nota ditemukan</p>
                    <p class="text-xs text-gray-400">Belum ada transaksi yang sesuai pencarian atau filter ini.</p>
                </div>
            @endforelse
        </div>

        @if ($transactions->hasPages())
            <div class="pt-1">
                {{ $transactions->links() }}
            </div>
        @endif

        <!-- Drawer Detail Nota -->
        @include('cashier.partials.sale-detail-drawer', ['transactions' => $transactions])
    </div>
</x-app-layout>
