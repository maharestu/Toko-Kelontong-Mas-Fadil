<!-- Subheader Daftar -->
<div class="flex items-center justify-between text-xs px-0.5 pt-1">
    <div class="text-gray-400 font-bold uppercase tracking-wider text-[10px] sm:text-[11px]">
        <span id="customers-count-label" class="text-gray-600 font-extrabold">{{ $customers->count() }}</span> KUSTOMER TERDAFTAR
    </div>
</div>

<!-- Daftar Kartu Customer -->
<div id="customers-cards-list" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 {{ $customers->isNotEmpty() ? '' : 'hidden' }}">
    @foreach ($customers as $cust)
        <button type="button"
            onclick="openCustomerModal('customer-detail-drawer-{{ $cust['id'] }}')"
            data-customer-id="{{ $cust['id'] }}"
            data-customer-name="{{ $cust['name'] }}"
            data-search-text="{{ mb_strtolower($cust['name'].' '.($cust['phone'] ?? '').' '.$cust['formatted_phone']) }}"
            class="js-customer-card w-full bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] hover:border-gray-200 text-left space-y-3 transition cursor-pointer">

            <!-- Baris Atas: Inisial, Nama, HP & Transaksi, Chevron -->
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#173628] border border-emerald-100 font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $cust['initials'] }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 truncate">{{ $cust['name'] }}</h3>
                        <p class="text-[11px] text-gray-400 mt-0.5 truncate">
                            {{ $cust['formatted_phone'] }} &bull; {{ $cust['transactions_count'] }} transaksi
                        </p>
                    </div>
                </div>

                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </div>

            <!-- Baris Bawah: Total Belanja & Badge Status Kasbon -->
            <div class="pt-2.5 border-t border-gray-50 flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] text-gray-400 block leading-tight">Total Belanja</span>
                    <span class="text-xs sm:text-sm font-extrabold text-gray-900 tabular-nums">
                        Rp {{ number_format($cust['total_spent'], 0, ',', '.') }}
                    </span>
                </div>

                @if ($cust['kasbon_status'] === 'overdue')
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100 tabular-nums shrink-0">
                        JATUH TEMPO Rp {{ number_format($cust['unpaid_kasbon'], 0, ',', '.') }}
                    </span>
                @elseif ($cust['kasbon_status'] === 'unpaid')
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/70 tabular-nums shrink-0">
                        KASBON Rp {{ number_format($cust['unpaid_kasbon'], 0, ',', '.') }}
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0">
                        TANPA KASBON
                    </span>
                @endif
            </div>
        </button>
    @endforeach
</div>

<!-- Empty State -->
<div id="customers-empty-state" class="bg-white rounded-2xl p-8 border border-gray-100 text-center space-y-2 {{ $customers->isEmpty() ? '' : 'hidden' }}">
    <p class="text-sm font-bold text-gray-700">Belum ada pelanggan yang cocok</p>
    <p class="text-xs text-gray-400">Tambah pelanggan baru atau ubah kata kunci pencarian.</p>
    <a href="{{ route('customers.index') }}" class="js-customer-reset-filter mt-1 inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
        Reset Filter
    </a>
</div>

<!-- Drawer Detail Customer per Item -->
@foreach ($customers as $cust)
    <div id="customer-detail-drawer-{{ $cust['id'] }}" data-customer-drawer-id="{{ $cust['id'] }}" class="js-customer-modal fixed inset-0 z-50 overflow-hidden hidden" role="dialog" aria-modal="true">
        <div onclick="closeCustomerModal('customer-detail-drawer-{{ $cust['id'] }}')" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

        <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[88vh] md:max-h-[85vh] flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-emerald-50 text-[#173628] font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $cust['initials'] }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 truncate">{{ $cust['name'] }}</h3>
                        <p class="text-[11px] text-gray-400 truncate">{{ $cust['formatted_phone'] }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeCustomerModal('customer-detail-drawer-{{ $cust['id'] }}')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
                <!-- Statistik Pelanggan -->
                <div class="grid grid-cols-3 gap-2">
                    <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100">
                        <span class="text-[10px] text-gray-400 block">Transaksi</span>
                        <span class="text-xs font-extrabold text-gray-900">{{ $cust['transactions_count'] }} nota</span>
                    </div>
                    <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100">
                        <span class="text-[10px] text-gray-400 block">Total Belanja</span>
                        <span class="text-xs font-extrabold text-gray-900 tabular-nums">Rp {{ number_format($cust['total_spent'], 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-2xl p-3 border {{ $cust['unpaid_kasbon'] > 0 ? 'bg-amber-50 border-amber-200/70' : 'bg-emerald-50 border-emerald-100' }}">
                        <span class="text-[10px] text-gray-500 block">Sisa Kasbon</span>
                        <span class="text-xs font-extrabold tabular-nums {{ $cust['unpaid_kasbon'] > 0 ? 'text-amber-900' : 'text-[#173628]' }}">
                            Rp {{ number_format($cust['unpaid_kasbon'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <!-- Alamat & Catatan -->
                <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 space-y-1.5 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 uppercase block">Alamat</span>
                        <p class="text-gray-700">{{ $cust['address'] ?: 'Belum ada alamat tercatat' }}</p>
                    </div>
                    @if ($cust['notes'])
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase block pt-1">Catatan</span>
                            <p class="text-gray-700">{{ $cust['notes'] }}</p>
                        </div>
                    @endif
                </div>

                <!-- Riwayat Transaksi Terakhir -->
                <div class="space-y-1.5">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Transaksi Terakhir</span>
                    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-50">
                        @forelse ($cust['recent_sales'] as $sale)
                            @php
                                $saleBadgeClasses = match ($sale['badge_label']) {
                                    'JATUH TEMPO' => 'bg-rose-50 text-rose-700',
                                    'KASBON' => 'bg-amber-50 text-amber-800',
                                    default => 'bg-emerald-50 text-emerald-700',
                                };
                            @endphp
                            <div class="p-3 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold text-gray-900">{{ $sale['nota_code'] }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $sale['date_label'] }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-gray-900 tabular-nums">Rp {{ number_format($sale['total_amount'], 0, ',', '.') }}</p>
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $saleBadgeClasses }}">
                                        {{ $sale['badge_label'] }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="p-3 text-center text-[11px] text-gray-400">
                                Belum ada riwayat transaksi.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Aksi Cepat -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('cashier.index', ['customer_id' => $cust['id']]) }}"
                       class="bg-[#173628] hover:bg-[#10271c] text-white text-xs font-bold py-3 rounded-xl text-center transition">
                        Transaksi Baru
                    </a>
                    @if ($cust['unpaid_kasbon'] > 0)
                        <a href="{{ route('kasbon.index', ['search' => $cust['name']]) }}"
                           class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold py-3 rounded-xl text-center transition">
                            Bayar Kasbon
                        </a>
                    @else
                        <a href="{{ route('customers.edit', $cust['id']) }}"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold py-3 rounded-xl text-center transition">
                            Edit Data
                        </a>
                    @endif
                </div>

                @if ($cust['unpaid_kasbon'] > 0 || $cust['transactions_count'] === 0)
                    <div class="flex items-center justify-between pt-1 border-t border-gray-100">
                        @if ($cust['unpaid_kasbon'] > 0)
                            <a href="{{ route('customers.edit', $cust['id']) }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900">
                                Edit Profil Kustomer
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($cust['transactions_count'] === 0)
                            <button type="button" onclick="openCustomerDeleteModal({{ $cust['id'] }})"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                                Hapus Kustomer
                            </button>
                        @endif
                    </div>
                @endif
                </div>
            </div>
        </div>
    </div>
@endforeach
