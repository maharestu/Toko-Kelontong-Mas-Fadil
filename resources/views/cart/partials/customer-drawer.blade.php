@props([
    'openCustomerDrawer' => false,
    'customers' => collect(),
    'customerType' => 'umum',
    'cartState' => [],
])

<!-- Drawer: Pilih Pelanggan & Tipe Layanan -->
<div id="customer-drawer" class="fixed inset-0 z-50 overflow-hidden {{ $openCustomerDrawer ? '' : 'hidden' }}" role="dialog" aria-modal="true">
    <div data-close-drawer="customer-drawer" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>

    <div class="fixed inset-0 flex items-end md:items-center justify-center md:p-4 pointer-events-none">
        <div class="pointer-events-auto w-full max-w-[500px] md:max-w-lg bg-white rounded-t-3xl md:rounded-3xl shadow-2xl max-h-[88vh] md:max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Pelanggan</h3>
            </div>
            <button type="button" data-close-drawer="customer-drawer" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="p-4 overflow-y-auto no-scrollbar space-y-4">
            <!-- Pelanggan Terdaftar -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">PELANGGAN TERDAFTAR</span>
                </div>

                <input type="text" id="customer-drawer-search" placeholder="Cari nama atau no. HP..."
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#173628]">

                <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden max-h-56 overflow-y-auto">
                    @foreach ($customers as $cust)
                        <form method="POST" action="{{ route('cashier.cart.preferences') }}"
                            class="js-customer-option"
                            data-customer-id="{{ $cust['id'] }}"
                            data-customer-name="{{ $cust['name'] }}"
                            data-customer-initials="{{ $cust['initials'] }}"
                            data-customer-address="{{ $cust['address'] ?? '' }}"
                            data-search="{{ mb_strtolower($cust['name'].' '.($cust['phone'] ?? '')) }}">
                            @csrf
                            <input type="hidden" name="customer_type" value="registered">
                            <input type="hidden" name="customer_id" value="{{ $cust['id'] }}">
                            <button type="submit"
                                class="js-customer-option-btn w-full p-3 flex items-center justify-between gap-2 text-left hover:bg-gray-50 transition cursor-pointer {{ $customerType === 'registered' && (int) ($cartState['customer_id'] ?? 0) === (int) $cust['id'] ? 'bg-emerald-50/60' : 'bg-white' }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-emerald-50 text-[#173628] font-bold text-[11px] flex items-center justify-center shrink-0">{{ $cust['initials'] }}</div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-gray-900 truncate">{{ $cust['name'] }}</p>
                                        <p class="text-[10px] text-gray-400 truncate">{{ ($cust['phone'] ?: 'Tanpa No. HP').' • '.$cust['transactions_count'].' transaksi' }}</p>
                                    </div>
                                </div>
                                @if ($cust['unpaid_kasbon'] > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-800 shrink-0">
                                        Kasbon Rp {{ number_format($cust['unpaid_kasbon'], 0, ',', '.') }}
                                    </span>
                                @endif
                            </button>
                        </form>
                    @endforeach
                    <div id="customer-drawer-empty" class="p-4 text-center text-xs text-gray-400 {{ $customers->isEmpty() ? '' : 'hidden' }}">
                        Pelanggan tidak ditemukan.
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
