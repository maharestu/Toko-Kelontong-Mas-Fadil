<script type="application/json" id="laporan-data">@json(['reportData' => $reportData, 'storeName' => config('app.name', 'Toko Mas Adil')])</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
    const formatRupiah = (amount) => 'Rp ' + Number(amount).toLocaleString('id-ID');

    document.addEventListener('DOMContentLoaded', () => {
        const dataEl = document.getElementById('laporan-data');
        if (!dataEl) {
            return;
        }

        const { reportData: REPORT_DATA, storeName: rawStoreName } = JSON.parse(dataEl.textContent);
        const storeName = String(rawStoreName || 'Toko Mas Adil').toUpperCase();

        const appState = {
            period: 'today',
            chartMetric: 'laba',
            selectedBarIndex: REPORT_DATA.today.defaultBarIndex ?? 0,
            activeDetailTab: 'products',
            exportPeriod: 'today',
            exportSheets: { summary: true, products: true, transactions: true, payments: true },
        };

        function showToast(msg) {
            const container = document.getElementById('toast-container');
            document.getElementById('toast-message').textContent = msg;
            container.classList.remove('opacity-0', 'translate-y-2');
            container.classList.add('opacity-100', 'translate-y-0');
            setTimeout(() => {
                container.classList.remove('opacity-100', 'translate-y-0');
                container.classList.add('opacity-0', 'translate-y-2');
            }, 2500);
        }

        function applyTrendBadge(elId, trend) {
            const el = document.getElementById(elId);
            el.textContent = trend.text;
            el.className = trend.positive
                ? 'inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-[#173628] tabular-nums'
                : 'inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 tabular-nums';
        }

        function renderAll() {
            const data = REPORT_DATA[appState.period];
            document.getElementById('date-range-label').textContent = data.dateRange;
            document.getElementById('quick-export-desc').textContent = `4 sheet lengkap • Periode ${data.label}`;

            document.getElementById('kpi-omzet').textContent = formatRupiah(data.omzet);
            applyTrendBadge('kpi-omzet-trend', data.omzetTrend);
            document.getElementById('kpi-laba').textContent = formatRupiah(data.laba);
            applyTrendBadge('kpi-laba-trend', data.labaTrend);
            document.getElementById('kpi-margin').textContent = data.margin;
            document.getElementById('kpi-trx-count').textContent = `${data.trxCount} Trx`;
            applyTrendBadge('kpi-trx-trend', data.trxTrend);
            document.getElementById('kpi-avg-trx').textContent = formatRupiah(data.avgTrx);
            applyTrendBadge('kpi-avg-trend', data.avgTrend);

            renderBarChart();
            renderDetailTab();
        }

        function renderBarChart() {
            const data = REPORT_DATA[appState.period];
            const chartItems = data.chart;
            const metric = appState.chartMetric;
            const container = document.getElementById('bar-chart-container');

            if (!chartItems || chartItems.length === 0) {
                document.getElementById('chart-selected-date').textContent = data.dateRange;
                document.getElementById('chart-selected-value').textContent = formatRupiah(metric === 'laba' ? data.laba : data.omzet);
                container.innerHTML = `<div class="w-full h-full flex items-center justify-center text-xs text-gray-400">Belum ada data penjualan untuk periode ini.</div>`;
                return;
            }

            const maxVal = Math.max(...chartItems.map(item => item[metric]), 1);
            const selectedItem = chartItems[appState.selectedBarIndex] || chartItems[0];

            document.getElementById('chart-selected-date').textContent = selectedItem.fullDate;
            document.getElementById('chart-selected-value').textContent = formatRupiah(selectedItem[metric]);

            container.innerHTML = chartItems.map((item, idx) => {
                const isSelected = idx === appState.selectedBarIndex;
                const heightPct = item[metric] > 0 ? Math.max(16, Math.round((item[metric] / maxVal) * 100)) : 8;
                return `
                    <button type="button" data-bar-index="${idx}" class="flex-1 h-full flex flex-col items-center justify-end gap-2 group focus:outline-none cursor-pointer">
                        <div class="w-full flex-1 flex items-end justify-center">
                            <div style="height: ${heightPct}%" class="w-full max-w-[34px] rounded-t-md rounded-b-[3px] transition-all duration-300 ${isSelected ? 'bg-[#173628]' : 'bg-[#C8DDD5] group-hover:bg-[#A6C7BC]'}"></div>
                        </div>
                        <span class="text-[11px] leading-none ${isSelected ? 'font-bold text-[#173628]' : 'font-medium text-gray-400'}">${item.label}</span>
                    </button>
                `;
            }).join('');

            container.querySelectorAll('[data-bar-index]').forEach(btn => {
                btn.addEventListener('click', () => {
                    appState.selectedBarIndex = Number(btn.getAttribute('data-bar-index'));
                    renderBarChart();
                });
            });
        }

        function renderDetailTab() {
            const data = REPORT_DATA[appState.period];
            const container = document.getElementById('detail-tab-content');
            const tab = appState.activeDetailTab;
            const items = data[tab] || [];

            const emptyMessages = {
                products: 'Belum ada data produk terjual untuk periode ini.',
                transactions: 'Belum ada riwayat transaksi untuk periode ini.',
                payments: 'Belum ada rekap pembayaran untuk periode ini.',
            };

            if (items.length === 0) {
                container.innerHTML = `<p class="text-xs text-gray-400 text-center py-4">${emptyMessages[tab]}</p>`;
                return;
            }

            const rowTemplates = {
                products: (p, idx) => `
                    <div class="py-2.5 first:pt-0.5 last:pb-0.5 flex items-center gap-3">
                        <div class="w-6 h-6 rounded-lg ${idx === 0 ? 'bg-[#173628] text-white' : 'bg-gray-100 border border-gray-200/70 text-gray-600'} text-[11px] font-bold flex items-center justify-center shrink-0">${idx + 1}</div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-semibold text-gray-900 truncate">${p.name}</div>
                            <div class="text-[11px] text-gray-400">Terjual: ${p.sold} ${p.unit}</div>
                        </div>
                        <div class="text-xs font-bold text-[#173628] tabular-nums">${formatRupiah(p.revenue)}</div>
                    </div>`,
                transactions: (t) => `
                    <div class="py-2.5 first:pt-0.5 last:pb-0.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-gray-900">${t.id} <span class="font-normal text-gray-400">• ${t.method}</span></div>
                            <div class="text-[11px] text-gray-400 truncate">${t.fullTime} • ${t.itemsCount} item • ${t.customer}</div>
                        </div>
                        <div class="text-xs font-bold text-[#173628] tabular-nums shrink-0">${formatRupiah(t.total)}</div>
                    </div>`,
                payments: (pm) => `
                    <div class="py-2.5 first:pt-0.5 last:pb-0.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-gray-900">${pm.method}</div>
                            <div class="text-[11px] text-gray-400">${pm.trx} transaksi (${pm.percent}%)</div>
                        </div>
                        <div class="text-xs font-bold text-[#173628] tabular-nums">${formatRupiah(pm.amount)}</div>
                    </div>`,
            };

            container.innerHTML = `<div class="divide-y divide-gray-100">${items.map(rowTemplates[tab]).join('')}</div>`;
        }

        function syncExportModalUI() {
            document.querySelectorAll('.export-period-btn').forEach(btn => {
                const active = btn.getAttribute('data-export-period') === appState.exportPeriod;
                btn.className = active
                    ? 'export-period-btn py-1.5 text-xs font-semibold rounded-lg bg-white text-[#173628] border border-gray-100 transition-all cursor-pointer'
                    : 'export-period-btn py-1.5 text-xs font-semibold rounded-lg text-gray-500 transition-all cursor-pointer';
            });

            let selectedCount = 0;
            document.querySelectorAll('.export-sheet-cb').forEach(cb => {
                cb.checked = !!appState.exportSheets[cb.value];
                if (cb.checked) selectedCount++;
            });

            document.getElementById('selected-sheets-count').textContent = `${selectedCount}/4 dipilih`;
            const downloadBtn = document.getElementById('confirm-download-btn');
            downloadBtn.disabled = selectedCount === 0;
            downloadBtn.classList.toggle('opacity-50', selectedCount === 0);
            downloadBtn.classList.toggle('cursor-not-allowed', selectedCount === 0);
        }

        function exportToExcel(periodKey, sheets) {
            if (typeof XLSX === 'undefined') {
                showToast('Library Excel belum termuat. Periksa koneksi internet.');
                return;
            }

            const data = REPORT_DATA[periodKey];
            const workbook = XLSX.utils.book_new();
            const exportedAt = new Date().toLocaleString('id-ID', {
                day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
            });
            let sheetAdded = false;

            const borderThin = {
                top: { style: 'thin', color: { rgb: 'E2E8F0' } },
                bottom: { style: 'thin', color: { rgb: 'E2E8F0' } },
                left: { style: 'thin', color: { rgb: 'E2E8F0' } },
                right: { style: 'thin', color: { rgb: 'E2E8F0' } },
            };
            const borderTotal = {
                top: { style: 'medium', color: { rgb: '173628' } },
                bottom: { style: 'double', color: { rgb: '173628' } },
                left: { style: 'thin', color: { rgb: 'CBD5E1' } },
                right: { style: 'thin', color: { rgb: 'CBD5E1' } },
            };

            const styles = {
                title: { font: { name: 'Calibri', sz: 14, bold: true, color: { rgb: '173628' } }, alignment: { horizontal: 'left', vertical: 'center' } },
                subtitle: { font: { name: 'Calibri', sz: 10, italic: true, color: { rgb: '64748B' } }, alignment: { horizontal: 'left', vertical: 'center' } },
                sectionTitle: { font: { name: 'Calibri', sz: 11, bold: true, color: { rgb: '173628' } }, alignment: { horizontal: 'left', vertical: 'center' } },
                header: (align = 'left') => ({
                    font: { name: 'Calibri', sz: 10, bold: true, color: { rgb: 'FFFFFF' } },
                    fill: { fgColor: { rgb: '173628' } },
                    border: borderThin,
                    alignment: { horizontal: align, vertical: 'center', wrapText: true },
                }),
                cell: (rowIdx, align = 'left', numFmt = null, bold = false) => ({
                    font: { name: 'Calibri', sz: 10, bold, color: { rgb: '1E293B' } },
                    fill: { fgColor: { rgb: rowIdx % 2 === 1 ? 'F8FAFC' : 'FFFFFF' } },
                    border: borderThin,
                    alignment: { horizontal: align, vertical: 'center' },
                    ...(numFmt ? { numFmt } : {}),
                }),
                total: (align = 'left', numFmt = null) => ({
                    font: { name: 'Calibri', sz: 10, bold: true, color: { rgb: '173628' } },
                    fill: { fgColor: { rgb: 'ECFDF5' } },
                    border: borderTotal,
                    alignment: { horizontal: align, vertical: 'center' },
                    ...(numFmt ? { numFmt } : {}),
                }),
                empty: { font: { name: 'Calibri', sz: 10, italic: true, color: { rgb: '94A3B8' } }, border: borderThin, alignment: { horizontal: 'center', vertical: 'center' } },
            };

            const setCellStyle = (ws, r, c, style) => {
                const addr = XLSX.utils.encode_cell({ r, c });
                if (!ws[addr]) ws[addr] = { t: 's', v: '' };
                ws[addr].s = style;
            };

            const buildTableSheet = ({ sheetTitle, headers, rows, colWidths, alignments, numFmts = [], totalRow = null, emptyMessage = 'Belum ada data pada periode ini.' }) => {
                const colCount = headers.length;
                const aoa = [
                    [`${sheetTitle} — ${storeName}`],
                    [`Periode: ${data.label} (${data.dateRange})  •  Diunduh: ${exportedAt}`],
                    [],
                    headers,
                    ...(rows.length === 0 ? [[emptyMessage, ...Array(colCount - 1).fill('')]] : rows),
                ];

                const totalRowIdx = totalRow && rows.length > 0 ? aoa.length : -1;
                if (totalRowIdx !== -1) aoa.push(totalRow);

                const ws = XLSX.utils.aoa_to_sheet(aoa);
                ws['!merges'] = [
                    { s: { r: 0, c: 0 }, e: { r: 0, c: colCount - 1 } },
                    { s: { r: 1, c: 0 }, e: { r: 1, c: colCount - 1 } },
                ];
                ws['!cols'] = colWidths.map(wch => ({ wch }));
                ws['!rows'] = [{ hpt: 24 }, { hpt: 18 }, { hpt: 10 }, { hpt: 24 }];

                setCellStyle(ws, 0, 0, styles.title);
                setCellStyle(ws, 1, 0, styles.subtitle);
                headers.forEach((_, c) => setCellStyle(ws, 3, c, styles.header(alignments[c] || 'left')));

                if (rows.length === 0) {
                    ws['!merges'].push({ s: { r: 4, c: 0 }, e: { r: 4, c: colCount - 1 } });
                    headers.forEach((_, c) => setCellStyle(ws, 4, c, styles.empty));
                } else {
                    rows.forEach((_, i) => headers.forEach((__, c) => setCellStyle(ws, 4 + i, c, styles.cell(i, alignments[c] || 'left', numFmts[c] || null))));
                }

                if (totalRowIdx !== -1) {
                    headers.forEach((_, c) => setCellStyle(ws, totalRowIdx, c, styles.total(alignments[c] || 'left', numFmts[c] || null)));
                }
                return ws;
            };

            if (sheets.summary) {
                const marginVal = typeof data.margin === 'number' ? `${data.margin.toFixed(1)}%` : String(data.margin || '0%');
                const summaryAoa = [
                    [`LAPORAN RINGKASAN KEUANGAN — ${storeName}`],
                    [`Periode: ${data.label} (${data.dateRange})  •  Diunduh: ${exportedAt}`],
                    [],
                    ['Metrik Utama', 'Nilai', 'Tren vs Periode Lalu'],
                    ['Total Omzet', Number(data.omzet || 0), data.omzetTrend?.text || '-'],
                    ['Laba Kotor', Number(data.laba || 0), data.labaTrend?.text || '-'],
                    ['Margin Laba', marginVal, '-'],
                    ['Total Transaksi', Number(data.trxCount || 0), data.trxTrend?.text || '-'],
                    ['Rata-rata per Transaksi', Number(data.avgTrx || 0), data.avgTrend?.text || '-'],
                ];

                const chartRows = data.chart || [];
                const chartSectionRow = summaryAoa.length + 1;
                const chartHeaderRow = summaryAoa.length + 2;
                let chartTotalRow = -1;

                if (chartRows.length > 0) {
                    summaryAoa.push([], ['RINCIAN PERGERAKAN HARIAN / PERIODE'], ['Waktu / Tanggal', 'Omzet (Rp)', 'Laba (Rp)']);
                    let sumOmzet = 0, sumLaba = 0;
                    chartRows.forEach(c => {
                        const o = Number(c.omzet || 0), l = Number(c.laba || 0);
                        sumOmzet += o; sumLaba += l;
                        summaryAoa.push([c.fullDate, o, l]);
                    });
                    chartTotalRow = summaryAoa.length;
                    summaryAoa.push(['TOTAL', sumOmzet, sumLaba]);
                }

                const wsSummary = XLSX.utils.aoa_to_sheet(summaryAoa);
                wsSummary['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: 2 } }, { s: { r: 1, c: 0 }, e: { r: 1, c: 2 } }];
                wsSummary['!cols'] = [{ wch: 32 }, { wch: 22 }, { wch: 24 }];
                wsSummary['!rows'] = [{ hpt: 24 }, { hpt: 18 }, { hpt: 10 }, { hpt: 24 }];

                setCellStyle(wsSummary, 0, 0, styles.title);
                setCellStyle(wsSummary, 1, 0, styles.subtitle);
                ['left', 'right', 'center'].forEach((a, c) => setCellStyle(wsSummary, 3, c, styles.header(a)));

                ['"Rp "#,##0', '"Rp "#,##0', null, '#,##0', '"Rp "#,##0'].forEach((fmt, i) => {
                    setCellStyle(wsSummary, 4 + i, 0, styles.cell(i, 'left', null, true));
                    setCellStyle(wsSummary, 4 + i, 1, styles.cell(i, 'right', fmt));
                    setCellStyle(wsSummary, 4 + i, 2, styles.cell(i, 'center'));
                });

                if (chartRows.length > 0) {
                    wsSummary['!merges'].push({ s: { r: chartSectionRow, c: 0 }, e: { r: chartSectionRow, c: 2 } });
                    setCellStyle(wsSummary, chartSectionRow, 0, styles.sectionTitle);
                    ['left', 'right', 'right'].forEach((a, c) => setCellStyle(wsSummary, chartHeaderRow, c, styles.header(a)));
                    chartRows.forEach((_, i) => {
                        const r = chartHeaderRow + 1 + i;
                        setCellStyle(wsSummary, r, 0, styles.cell(i, 'left'));
                        setCellStyle(wsSummary, r, 1, styles.cell(i, 'right', '"Rp "#,##0'));
                        setCellStyle(wsSummary, r, 2, styles.cell(i, 'right', '"Rp "#,##0'));
                    });
                    setCellStyle(wsSummary, chartTotalRow, 0, styles.total('left'));
                    setCellStyle(wsSummary, chartTotalRow, 1, styles.total('right', '"Rp "#,##0'));
                    setCellStyle(wsSummary, chartTotalRow, 2, styles.total('right', '"Rp "#,##0'));
                }

                XLSX.utils.book_append_sheet(workbook, wsSummary, 'Ringkasan Keuangan');
                sheetAdded = true;
            }

            if (sheets.products) {
                const products = data.products || [];
                XLSX.utils.book_append_sheet(workbook, buildTableSheet({
                    sheetTitle: 'LAPORAN PRODUK TERLARIS',
                    headers: ['No', 'Nama Produk', 'Satuan', 'Qty Terjual', 'Total Omzet', 'Estimasi Laba'],
                    rows: products.map((p, idx) => [idx + 1, p.name, p.unit || '-', Number(p.sold || 0), Number(p.revenue || 0), Number(p.profit || 0)]),
                    colWidths: [6, 32, 12, 14, 20, 20],
                    alignments: ['center', 'left', 'center', 'right', 'right', 'right'],
                    numFmts: ['#,##0', null, null, '#,##0', '"Rp "#,##0', '"Rp "#,##0'],
                    totalRow: ['', 'TOTAL', '', products.reduce((s, p) => s + Number(p.sold || 0), 0), products.reduce((s, p) => s + Number(p.revenue || 0), 0), products.reduce((s, p) => s + Number(p.profit || 0), 0)],
                }), 'Produk Terlaris');
                sheetAdded = true;
            }

            if (sheets.transactions) {
                const transactions = data.transactions || [];
                XLSX.utils.book_append_sheet(workbook, buildTableSheet({
                    sheetTitle: 'RIWAYAT TRANSAKSI PENJUALAN',
                    headers: ['No. Nota', 'Waktu Transaksi', 'Pelanggan', 'Metode Bayar', 'Jumlah Item', 'Total Belanja'],
                    rows: transactions.map(t => [t.id, t.fullTime, t.customer || 'Umum', t.method, Number(t.itemsCount || 0), Number(t.total || 0)]),
                    colWidths: [16, 22, 24, 16, 14, 20],
                    alignments: ['center', 'left', 'left', 'center', 'right', 'right'],
                    numFmts: [null, null, null, null, '#,##0', '"Rp "#,##0'],
                    totalRow: ['TOTAL', `${transactions.length} Transaksi`, '', '', transactions.reduce((s, t) => s + Number(t.itemsCount || 0), 0), transactions.reduce((s, t) => s + Number(t.total || 0), 0)],
                }), 'Riwayat Transaksi');
                sheetAdded = true;
            }

            if (sheets.payments) {
                const payments = data.payments || [];
                XLSX.utils.book_append_sheet(workbook, buildTableSheet({
                    sheetTitle: 'REKAP METODE PEMBAYARAN',
                    headers: ['Metode Pembayaran', 'Jumlah Transaksi', 'Total Nominal', 'Persentase'],
                    rows: payments.map(pm => [pm.method, Number(pm.trx || 0), Number(pm.amount || 0), Number(pm.percent || 0)]),
                    colWidths: [24, 18, 22, 14],
                    alignments: ['left', 'right', 'right', 'right'],
                    numFmts: [null, '#,##0', '"Rp "#,##0', '0.0"%"'],
                    totalRow: ['TOTAL', payments.reduce((s, pm) => s + Number(pm.trx || 0), 0), payments.reduce((s, pm) => s + Number(pm.amount || 0), 0), 100],
                }), 'Rekap Pembayaran');
                sheetAdded = true;
            }

            if (!sheetAdded) {
                showToast('Pilih minimal 1 sheet untuk diunduh.');
                return;
            }

            const filename = `Laporan_Toko_${data.fileSuffix}_${new Date().toISOString().slice(0, 10)}.xlsx`;
            XLSX.writeFile(workbook, filename);
            showToast(`Berhasil mengunduh ${filename}`);
        }

        const bindSwitch = (selector, attr, activeCls, inactiveCls, onSelect) => {
            document.querySelectorAll(selector).forEach(btn => {
                btn.addEventListener('click', () => {
                    const val = btn.getAttribute(attr);
                    document.querySelectorAll(selector).forEach(b => {
                        b.className = b.getAttribute(attr) === val ? activeCls : inactiveCls;
                    });
                    onSelect(val);
                });
            });
        };

        bindSwitch('.period-btn', 'data-period',
            'period-btn py-2 text-xs font-semibold rounded-lg bg-white text-[#173628] border border-gray-100 shadow-xs transition-all tap-scale cursor-pointer',
            'period-btn py-2 text-xs font-semibold rounded-lg text-gray-500 hover:text-gray-900 transition-all tap-scale cursor-pointer',
            (next) => {
                appState.period = next;
                appState.selectedBarIndex = REPORT_DATA[next].defaultBarIndex ?? 0;
                renderAll();
            }
        );

        bindSwitch('.metric-btn', 'data-metric',
            'metric-btn px-2.5 py-1 text-[11px] font-semibold rounded-md bg-white text-[#173628] border border-gray-100 transition-all cursor-pointer',
            'metric-btn px-2.5 py-1 text-[11px] font-semibold rounded-md text-gray-500 hover:text-gray-900 transition-all cursor-pointer',
            (m) => {
                appState.chartMetric = m;
                renderBarChart();
            }
        );

        bindSwitch('.detail-tab-btn', 'data-tab',
            'detail-tab-btn py-3 text-xs font-bold text-[#173628] border-b-2 border-[#173628] transition-colors cursor-pointer',
            'detail-tab-btn py-3 text-xs font-semibold text-gray-500 border-b-2 border-transparent hover:text-gray-900 transition-colors cursor-pointer',
            (tab) => {
                appState.activeDetailTab = tab;
                renderDetailTab();
            }
        );

        const modal = document.getElementById('export-modal');
        const openExportModal = () => {
            appState.exportPeriod = appState.period;
            syncExportModalUI();
            modal.classList.remove('hidden');
        };

        ['open-export-btn', 'customize-export-btn'].forEach(id => document.getElementById(id).addEventListener('click', openExportModal));
        ['close-export-btn', 'export-backdrop'].forEach(id => document.getElementById(id).addEventListener('click', () => modal.classList.add('hidden')));

        document.querySelectorAll('.export-period-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                appState.exportPeriod = btn.getAttribute('data-export-period');
                syncExportModalUI();
            });
        });

        document.querySelectorAll('.export-sheet-cb').forEach(cb => {
            cb.addEventListener('change', () => {
                appState.exportSheets[cb.value] = cb.checked;
                syncExportModalUI();
            });
        });

        document.getElementById('quick-export-btn').addEventListener('click', () => {
            exportToExcel(appState.period, { summary: true, products: true, transactions: true, payments: true });
        });

        document.getElementById('confirm-download-btn').addEventListener('click', () => {
            modal.classList.add('hidden');
            exportToExcel(appState.exportPeriod, appState.exportSheets);
        });

        renderAll();
    });
</script>
