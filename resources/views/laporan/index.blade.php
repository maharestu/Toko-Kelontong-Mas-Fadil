<x-app-layout :title="'Laporan - '.config('app.name')" active="lainnya">
    <header class="h-[58px] bg-white/95 backdrop-blur-md border-b border-gray-100 px-4 lg:px-8 sticky top-0 z-20">
        <div class="relative max-w-7xl mx-auto w-full h-full flex items-center justify-between">
            <a id="back-lainnya-btn" href="{{ route('lainnya') }}" class="flex items-center gap-1.5 text-[#173628] hover:text-[#10271c] text-sm font-semibold py-2 pr-2 -ml-1 rounded-lg tap-scale">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                </svg>
                <span>Lainnya</span>
            </a>

            <h1 class="text-base font-bold tracking-tight text-gray-900 absolute left-1/2 -translate-x-1/2 pointer-events-none">Laporan</h1>

            <button id="open-export-btn" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200/70 text-[#173628] hover:bg-emerald-100 text-xs font-semibold tap-scale cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-[15px] h-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/>
                </svg>
                <span>Excel</span>
            </button>
        </div>
    </header>

    <div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-6">
        <section aria-label="Filter Periode" class="space-y-2">
            <div id="period-switcher" class="bg-gray-100 border border-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1">
                @foreach (['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini'] as $key => $label)
                    <button type="button" data-period="{{ $key }}" @class([
                        'period-btn py-2 text-xs font-semibold rounded-lg transition-all tap-scale cursor-pointer',
                        'bg-white text-[#173628] border border-gray-100 shadow-xs' => $key === 'today',
                        'text-gray-500 hover:text-gray-900' => $key !== 'today',
                    ])>{{ $label }}</button>
                @endforeach
            </div>

            <div class="flex items-center justify-between px-1 text-xs">
                <div class="flex items-center gap-1.5 font-medium text-gray-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>
                    </svg>
                    <span id="date-range-label">{{ $reportData['today']['dateRange'] }}</span>
                </div>
                <span class="text-[11px] text-gray-400">Update otomatis</span>
            </div>
        </section>

        <section aria-label="Ringkasan Penjualan" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 lg:gap-4">
            @foreach ([
                ['label' => 'Total Omzet', 'valId' => 'kpi-omzet', 'trendId' => 'kpi-omzet-trend', 'trend' => $reportData['today']['omzetTrend'], 'value' => 'Rp '.number_format($reportData['today']['omzet'], 0, ',', '.'), 'sub' => 'vs periode lalu', 'subId' => null, 'highlight' => false],
                ['label' => 'Laba Bersih', 'valId' => 'kpi-laba', 'trendId' => 'kpi-laba-trend', 'trend' => $reportData['today']['labaTrend'], 'value' => 'Rp '.number_format($reportData['today']['laba'], 0, ',', '.'), 'sub' => $reportData['today']['margin'], 'subId' => 'kpi-margin', 'highlight' => true],
                ['label' => 'Total Transaksi', 'valId' => 'kpi-trx-count', 'trendId' => 'kpi-trx-trend', 'trend' => $reportData['today']['trxTrend'], 'value' => $reportData['today']['trxCount'].' Trx', 'sub' => 'Struk selesai', 'subId' => null, 'highlight' => false],
                ['label' => 'Rata-rata/Trx', 'valId' => 'kpi-avg-trx', 'trendId' => 'kpi-avg-trend', 'trend' => $reportData['today']['avgTrend'], 'value' => 'Rp '.number_format($reportData['today']['avgTrx'], 0, ',', '.'), 'sub' => 'Nilai per struk', 'subId' => null, 'highlight' => false],
            ] as $kpi)
                <div class="bg-white border border-gray-100 rounded-2xl p-3.5 flex flex-col justify-between shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)]">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-medium text-gray-500">{{ $kpi['label'] }}</span>
                        <span id="{{ $kpi['trendId'] }}" @class([
                            'inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[10px] font-semibold tabular-nums',
                            'bg-emerald-50 text-[#173628]' => $kpi['trend']['positive'],
                            'bg-rose-50 text-rose-700' => !$kpi['trend']['positive'],
                        ])>{{ $kpi['trend']['text'] }}</span>
                    </div>
                    <div id="{{ $kpi['valId'] }}" @class([
                        'mt-2 text-base font-bold tabular-nums tracking-tight',
                        'text-[#173628]' => $kpi['highlight'],
                        'text-gray-900' => !$kpi['highlight'],
                    ])>{{ $kpi['value'] }}</div>
                    <span @if($kpi['subId']) id="{{ $kpi['subId'] }}" @endif @class([
                        'mt-1 text-[11px]',
                        'text-[#173628] font-medium tabular-nums' => $kpi['highlight'],
                        'text-gray-400' => !$kpi['highlight'],
                    ])>{{ $kpi['sub'] }}</span>
                </div>
            @endforeach
        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)]">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/60 text-[#173628] flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-xs font-bold text-gray-900 leading-tight">Unduh Laporan Excel (.xlsx)</h2>
                    <p id="quick-export-desc" class="text-[11px] text-gray-500 mt-0.5 truncate">4 sheet lengkap • Periode Hari Ini</p>
                </div>
            </div>

            <div class="grid grid-cols-5 md:flex md:items-center gap-2 md:shrink-0">
                <button id="quick-export-btn" type="button" class="col-span-3 h-[38px] md:px-4 rounded-xl bg-[#173628] hover:bg-[#10271c] text-white text-xs font-semibold flex items-center justify-center gap-1.5 tap-scale cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-[15px] h-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                    <span>Download .xlsx</span>
                </button>
                <button id="customize-export-btn" type="button" class="col-span-2 h-[38px] md:px-4 rounded-xl bg-gray-100 hover:bg-emerald-50 border border-gray-200/80 text-[#173628] text-xs font-semibold flex items-center justify-center gap-1.5 tap-scale cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>
                    </svg>
                    <span>Atur Export</span>
                </button>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
        <section class="lg:col-span-7 bg-white border border-gray-100 rounded-2xl p-4 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>
                    </svg>
                    <h2 class="text-sm font-bold text-gray-900">Grafik Penjualan</h2>
                </div>

                <div class="bg-gray-100 border border-gray-200/70 p-0.5 rounded-lg inline-flex items-center">
                    @foreach (['omzet' => 'Omzet', 'laba' => 'Laba'] as $metric => $label)
                        <button type="button" data-metric="{{ $metric }}" @class([
                            'metric-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition-all cursor-pointer',
                            'bg-white text-[#173628] border border-gray-100' => $metric === 'laba',
                            'text-gray-500 hover:text-gray-900' => $metric !== 'laba',
                        ])>{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="bg-gray-50 border border-gray-200/70 rounded-xl px-3 py-2 mb-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-[#173628] shrink-0"></span>
                    <span id="chart-selected-date" class="text-xs font-medium text-gray-500 truncate">{{ $reportData['today']['dateRange'] }}</span>
                </div>
                <span id="chart-selected-value" class="text-xs font-bold text-[#173628] tabular-nums shrink-0">
                    Rp {{ number_format($reportData['today']['laba'], 0, ',', '.') }}
                </span>
            </div>

            <div class="relative pt-2">
                <div class="absolute inset-x-0 top-2 bottom-7 flex flex-col justify-between pointer-events-none">
                    <div class="border-b border-dashed border-gray-200/80 w-full"></div>
                    <div class="border-b border-dashed border-gray-200/80 w-full"></div>
                    <div class="border-b border-gray-200 w-full"></div>
                </div>
                <div id="bar-chart-container" class="relative z-10 h-[142px] lg:h-[220px] flex items-end justify-between gap-2 pt-2"></div>
            </div>
        </section>

        <section class="lg:col-span-5 bg-white border border-gray-100 rounded-2xl overflow-hidden shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)]">
            <div class="grid grid-cols-3 border-b border-gray-100 bg-gray-50/60">
                @foreach (['products' => 'Produk Terlaris', 'transactions' => 'Transaksi', 'payments' => 'Pembayaran'] as $tab => $label)
                    <button type="button" data-tab="{{ $tab }}" @class([
                        'detail-tab-btn py-3 text-xs border-b-2 transition-colors cursor-pointer',
                        'font-bold text-[#173628] border-[#173628]' => $tab === 'products',
                        'font-semibold text-gray-500 border-transparent hover:text-gray-900' => $tab !== 'products',
                    ])>{{ $label }}</button>
                @endforeach
            </div>
            <div id="detail-tab-content" class="p-3.5"></div>
        </section>
        </div>
    </div>

    <div id="export-modal" class="hidden fixed inset-0 z-50 flex flex-col justify-end md:justify-center md:items-center md:p-4" role="dialog" aria-modal="true">
        <div id="export-backdrop" class="fixed inset-0 bg-gray-900/50 backdrop-blur-[1.5px] animate-fade-in"></div>
        <div class="relative w-full max-w-[500px] md:max-w-lg mx-auto bg-white border-t md:border border-gray-200 rounded-t-3xl md:rounded-3xl pt-3 md:pt-5 pb-6 md:pb-5 px-4 sm:px-5 shadow-2xl animate-slide-up max-h-[88vh] md:max-h-[85vh] flex flex-col">
            <div class="w-10 h-1 bg-gray-300 rounded-full mx-auto mb-3 shrink-0 md:hidden"></div>
            <div class="flex items-start justify-between pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#173628] flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 leading-tight">Export ke Excel</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Pilih periode, sheet, &amp; format file</p>
                    </div>
                </div>
                <button id="close-export-btn" type="button" class="p-1.5 -mr-1 text-gray-400 hover:text-gray-700 rounded-full cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>

            <div class="overflow-y-auto no-scrollbar py-3.5 space-y-4">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600">Periode Laporan</label>
                    <div class="bg-gray-100 border border-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1">
                        @foreach (['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini'] as $key => $label)
                            <button type="button" data-export-period="{{ $key }}" @class([
                                'export-period-btn py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer',
                                'bg-white text-[#173628] border border-gray-100' => $key === 'today',
                                'text-gray-500' => $key !== 'today',
                            ])>{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600">Sheet yang Disertakan</label>
                        <span id="selected-sheets-count" class="text-[11px] font-semibold text-[#173628] tabular-nums">4/4 dipilih</span>
                    </div>
                    <div class="bg-white border border-gray-200/80 rounded-2xl divide-y divide-gray-100 overflow-hidden">
                        @foreach ([
                            ['value' => 'summary', 'title' => 'Ringkasan Keuangan', 'desc' => 'Omzet, laba bersih, margin, & grafik'],
                            ['value' => 'products', 'title' => 'Produk Terlaris', 'desc' => 'Qty terjual & total omzet per item'],
                            ['value' => 'transactions', 'title' => 'Riwayat Transaksi', 'desc' => 'No. struk, metode, & nominal'],
                            ['value' => 'payments', 'title' => 'Rekap Pembayaran', 'desc' => 'Tunai, QRIS, & Transfer'],
                        ] as $idx => $sheet)
                            <label class="flex items-center justify-between px-3.5 py-2.5 cursor-pointer hover:bg-gray-50">
                                <div class="flex items-center gap-2.5">
                                    <input type="checkbox" value="{{ $sheet['value'] }}" checked class="export-sheet-cb w-4 h-4 accent-[#173628] rounded cursor-pointer" />
                                    <div>
                                        <div class="text-xs font-semibold text-gray-900">{{ $sheet['title'] }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $sheet['desc'] }}</div>
                                    </div>
                                </div>
                                <span class="text-[10.5px] font-mono text-gray-400 bg-gray-100 px-1.5 py-0.5 rounded">Sheet {{ $idx + 1 }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="pt-2 shrink-0">
                <button id="confirm-download-btn" type="button" class="w-full h-[46px] rounded-xl bg-[#173628] hover:bg-[#10271c] text-white text-sm font-bold flex items-center justify-center gap-2 shadow-sm tap-scale cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                    <span>Download Excel (.xlsx)</span>
                </button>
            </div>
        </div>
    </div>

    <div id="toast-container" class="pointer-events-none fixed bottom-20 lg:bottom-6 inset-x-0 lg:left-64 z-50 flex justify-center px-4 transition-all duration-200 opacity-0 translate-y-2">
        <div class="bg-gray-900 text-white text-xs font-medium px-4 py-2.5 rounded-full shadow-lg flex items-center gap-2">
            <span id="toast-message">Notifikasi</span>
        </div>
    </div>

    @push('scripts')
        @include('laporan.laporan', ['reportData' => $reportData])
    @endpush
</x-app-layout>
