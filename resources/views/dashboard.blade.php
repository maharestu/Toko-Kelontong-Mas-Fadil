<x-app-layout>
    @php
        $adminUser = Auth::user();
        $hasAlerts = $criticalCount > 0;
    @endphp

    <div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-7xl mx-auto space-y-4 lg:space-y-6">
        <!-- 1. Header Profil & Toko -->
        <x-dashboard-header
            :user="$adminUser"
            :role-label="ucfirst($adminUser->role?->value ?? 'Admin')"
            :has-alerts="$hasAlerts"
            notification-title="Info Stok"
        >
            <x-slot:notifications>
                @if ($criticalCount > 0)
                    <a href="{{ route('restocks.index') }}" class="block p-2 rounded-xl bg-rose-50/70 border border-rose-100 hover:bg-rose-50 transition">
                        <div class="text-[11px] leading-snug">
                            <p class="font-bold text-rose-800">{{ $criticalCount }} Produk Stok Kritis (&le; 5)</p>
                            <p class="text-rose-600 mt-0.5">Tap untuk buka halaman restock dan catat barang masuk.</p>
                        </div>
                    </a>
                @else
                    <div class="py-3 text-center text-[11px] text-gray-400">
                        Belum ada pengingat baru.
                    </div>
                @endif
            </x-slot:notifications>
        </x-dashboard-header>

        <!-- 2. Shift & Tanggal Info Bar -->
        <div class="text-[11px] text-gray-500 px-0.5">
            <span>{{ $currentDateFormatted }} &bull; {{ $shiftName }} ({{ Auth::user()?->name ?? 'Mas Adil' }})</span>
        </div>

        <!-- 3 & 4. Hero Card + Quick Actions (Responsive Desktop Grid) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-stretch">
        <!-- 3. Hero Card: Penjualan Hari Ini -->
        <div class="lg:col-span-7 bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/90 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                    PENJUALAN HARI INI
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $growthPercentage >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-100' }} border">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 {{ $growthPercentage >= 0 ? 'text-emerald-600' : 'text-rose-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        @if($growthPercentage >= 0)
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                            <polyline points="16 7 22 7 22 13"/>
                        @else
                            <polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/>
                            <polyline points="16 17 22 17 22 11"/>
                        @endif
                    </svg>
                    <span>{{ $growthPercentage > 0 ? '+' : '' }}{{ $growthPercentage }}% vs kemarin</span>
                </span>
            </div>

            <div>
                <div class="flex items-baseline gap-1 text-gray-900">
                    <span class="text-sm font-semibold text-gray-500">Rp</span>
                    <span class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        {{ number_format($todayTotal, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 pt-2 border-t border-gray-50 text-[11px]">
                <div class="space-y-0.5 pr-2">
                    <p class="text-gray-400 text-[10px]">Jumlah Transaksi</p>
                    <p class="font-bold text-gray-800">{{ $todayCount }} nota</p>
                    <p class="text-gray-500 text-[10px]">Rata: Rp {{ number_format($todayAvg, 0, ',', '.') }}</p>
                </div>
                <div class="space-y-0.5 pl-2 border-l border-gray-50">
                    <p class="text-gray-400 text-[10px]">Estimasi Laba Kotor</p>
                    <p class="font-bold text-gray-800">Rp {{ number_format($todayProfit, 0, ',', '.') }}</p>
                    <p class="text-gray-500 text-[10px]">Margin efektif {{ $effectiveMargin }}%</p>
                </div>
            </div>
        </div>

        <!-- 4. Tombol Aksi Cepat (Quick Actions Grid) -->
        <div class="lg:col-span-5 grid grid-cols-3 gap-2.5 lg:gap-3">
            <!-- Kas Masuk -->
            <a href="{{ route('cashier.index') }}" class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 8v8"/>
                        <path d="M8 12h8"/>
                    </svg>
                </div>
                <span class="text-[11px] font-semibold text-gray-700">Kasir</span>
            </a>

            <!-- Cek Stok -->
            <a href="{{ route('restocks.index') }}" class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#123b28] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.12 6.4-6-3.4a2 2 0 0 0-2 0l-6 3.4a2 2 0 0 0-1 1.7v6.8a2 2 0 0 0 1 1.7l6 3.4a2 2 0 0 0 2 0l6-3.4a2 2 0 0 0 1-1.7V8.1a2 2 0 0 0-1-1.7z"/>
                        <path d="m3.3 7 8.7 5 8.7-5"/>
                        <path d="M12 22V12"/>
                    </svg>
                </div>
                <span class="text-[11px] font-semibold text-gray-700">Restok</span>
            </a>

            @if(Auth::user()?->isAdmin())
                <!-- Modal & Pengeluaran (Khusus Admin) -->
                <a href="{{ route('expenses.index') }}" class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                    <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/>
                            <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>
                            <path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Modal &amp; Pengeluaran</span>
                </a>
            @else
                <!-- Cek Kasbon (Khusus Kasir) -->
                <a href="{{ route('kasbon.index') }}" class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] flex flex-col items-center justify-center gap-2 hover:bg-gray-50 active:scale-95 transition-all text-center">
                    <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-800 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/>
                            <path d="M6 6h10"/>
                            <path d="M6 10h10"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Cek Kasbon</span>
                </a>
            @endif
        </div>

        </div>

        <!-- 5 & 6. Tren Penjualan + Stok Menipis -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">
        <!-- 5. Card: Tren Penjualan 7 Hari -->
        <div class="lg:col-span-7 bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-gray-900">Tren Penjualan (7 Hari)</h3>
                <span class="text-[11px] text-gray-400">
                    Rata-rata: <span class="font-semibold text-gray-600">Rp {{ $sevenDaysAvg >= 1000000 ? round($sevenDaysAvg / 1000000, 2) . 'jt' : number_format($sevenDaysAvg, 0, ',', '.') }}</span>
                </span>
            </div>

            <!-- Bar Chart Vertikal -->
            <div class="flex items-end justify-between gap-2 h-36 lg:h-48 pt-3 px-1">
                @foreach($sevenDaysTrend as $item)
                    <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end">
                        <span class="text-[9px] lg:text-[10px] font-medium text-gray-400">{{ $item['short_amount'] }}</span>
                        <div class="w-full max-w-[34px] lg:max-w-[44px] rounded-t-md transition-all duration-300 {{ $item['is_today'] ? 'bg-[#14281f] shadow-sm' : 'bg-gray-200' }}"
                             style="height: {{ $item['height_pct'] }}%;"></div>
                        <span class="text-[9px] lg:text-[10px] {{ $item['is_today'] ? 'font-bold text-[#14281f]' : 'font-medium text-gray-400' }} tracking-tight">
                            {{ $item['day_label'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 6. Card: Stok Menipis -->
        <div class="lg:col-span-5 bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="text-xs font-bold text-gray-900">Stok Menipis</h3>
                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold {{ $criticalCount > 0 ? 'bg-orange-100 text-orange-800' : 'bg-emerald-50 text-emerald-700' }}">
                        {{ $criticalCount > 0 ? $criticalCount . ' Kritis' : 'Aman' }}
                    </span>
                </div>
                <a href="{{ route('restocks.index') }}" class="text-[11px] font-semibold text-gray-800 hover:text-black flex items-center gap-1 transition">
                    <span>Catat Restock</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <!-- List Item Stok Menipis -->
            <div class="divide-y divide-gray-50 pt-1">
                @forelse($lowStockProducts as $product)
                    <div class="py-2.5 flex items-center justify-between first:pt-0 last:pb-0">
                        <div>
                            <p class="text-xs font-bold text-gray-900 leading-tight">{{ $product['name'] }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">Min. batas: {{ $product['min_stock'] }} {{ $product['unit'] }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-gray-800">{{ $product['stock'] }} {{ $product['unit'] }}</span>
                            @if($product['is_urgent'])
                                <span class="px-1.5 py-0.5 rounded text-[8.5px] font-bold bg-rose-100 text-rose-700 tracking-wider">
                                    {{ $product['status_label'] }}
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[8.5px] font-bold bg-orange-100 text-orange-700 tracking-wider">
                                    {{ $product['status_label'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-4 text-center">
                        <p class="text-xs font-semibold text-gray-600">Semua stok produk aman</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Belum ada produk aktif dengan stok 15 unit atau kurang.</p>
                    </div>
                @endforelse
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
