<!-- Tampilan Konfirmasi: Status Diperbarui -->
@php
    $receiptBadgeClasses = match ($receipt['status_value']) {
        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'dibatalkan' => 'bg-rose-50 text-rose-700 border-rose-100',
        'diantar' => 'bg-amber-50 text-amber-800 border-amber-200/70',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-4xl mx-auto space-y-4 lg:space-y-5">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3 pt-0.5">
        <div class="flex items-center gap-2 min-w-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#173628] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                <path d="m9 14 2 2 4-4"/>
            </svg>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-gray-900 truncate">Status Diperbarui</h1>
        </div>
        <span class="px-2.5 py-1 rounded-xl bg-gray-100 border border-gray-200/70 text-[11px] font-bold text-gray-700 shrink-0">
            {{ $receipt['resi_code'] }}
        </span>
    </div>

    <!-- Hero Status Confirmation Card -->
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] text-center space-y-4">
        <div class="w-12 h-12 rounded-2xl {{ $receipt['status_value'] === 'dibatalkan' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-[#173628]' }} flex items-center justify-center mx-auto">
            @if ($receipt['status_value'] === 'dibatalkan')
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            @else
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            @endif
        </div>

        <h2 class="text-lg sm:text-xl font-extrabold text-[#173628]">{{ $receipt['headline'] }}</h2>

        @if ($receipt['cash_received'] > 0)
            <div class="bg-gray-50 rounded-2xl px-4 py-3 border border-gray-100 flex items-center justify-between text-xs">
                <span class="text-gray-500 font-medium">Tunai Diterima</span>
                <span class="text-base sm:text-lg font-extrabold text-gray-900 tabular-nums">
                    Rp {{ number_format($receipt['cash_received'], 0, ',', '.') }}
                </span>
            </div>
        @else
            <div class="bg-gray-50 rounded-2xl px-4 py-3 border border-gray-100 flex items-center justify-between text-xs">
                <span class="text-gray-500 font-medium">Status Pembayaran</span>
                <span class="font-bold text-gray-900">{{ $receipt['payment_status_label'] }}</span>
            </div>
        @endif
    </div>

    <!-- Informasi Pengiriman -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 class="text-xs sm:text-sm font-bold text-gray-900">Informasi Pengiriman</h3>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold tracking-wider border {{ $receiptBadgeClasses }}">
                {{ $receipt['status_label'] }}
            </span>
        </div>

        <div class="space-y-2 text-xs">
            <div class="flex items-center justify-between gap-3">
                <span class="text-gray-400">Waktu</span>
                <span class="font-medium text-gray-900 text-right">{{ $receipt['time_label'] }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-gray-400">Kurir</span>
                <span class="font-medium text-gray-900 text-right">{{ $receipt['courier_name'] }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-gray-400">Penerima</span>
                <span class="font-medium text-gray-900 text-right">{{ $receipt['recipient_name'] }}</span>
            </div>
            <div class="flex items-start justify-between gap-3">
                <span class="text-gray-400 shrink-0">Alamat</span>
                <span class="font-medium text-gray-900 text-right">{{ $receipt['address'] }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-gray-400">Bukti</span>
                <span class="font-medium text-gray-900 text-right">
                    {{ $receipt['has_photo'] ? '1 foto terlampir' : 'Tanpa foto bukti' }}
                </span>
            </div>
            @if (! empty($receipt['notes']))
                <div class="flex items-start justify-between gap-3">
                    <span class="text-gray-400 shrink-0">Catatan</span>
                    <span class="font-medium text-gray-700 text-right">{{ $receipt['notes'] }}</span>
                </div>
            @endif
        </div>

        @if (! empty($receipt['photo_url']))
            <div class="pt-2 border-t border-gray-50">
                <img src="{{ $receipt['photo_url'] }}" alt="Bukti Pengiriman" class="w-full max-h-48 object-cover rounded-xl border border-gray-100">
            </div>
        @endif
    </div>

    <!-- Ringkasan Setoran Hari Ini -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3">
        <h3 class="text-xs sm:text-sm font-bold text-gray-900">Ringkasan Setoran Hari Ini</h3>

        <div class="flex items-center justify-between text-xs">
            <span class="text-gray-500">Tunai terkumpul</span>
            <span class="font-bold text-gray-900 tabular-nums">Rp {{ number_format($todayCashCollected, 0, ',', '.') }}</span>
        </div>

        <div class="bg-gray-50 rounded-2xl px-3.5 py-3 border border-gray-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-gray-800">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#173628]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                    <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                </svg>
                <span>Setor ke kasir</span>
            </div>
            <span id="courier-pending-deposit-amount" class="text-base font-extrabold text-gray-900 tabular-nums">
                Rp {{ number_format($todayCashPendingDeposit, 0, ',', '.') }}
            </span>
        </div>

        @if ($todayCashPendingDeposit > 0)
            <form id="courier-deposit-form" method="POST" action="{{ route('courier.cash.deposit') }}">
                @csrf
                <button type="submit" id="courier-deposit-submit-btn"
                    class="w-full py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 disabled:opacity-60 text-[#173628] border border-emerald-200/70 text-xs font-bold transition cursor-pointer">
                    Konfirmasi Sudah Setor ke Kasir
                </button>
            </form>
        @endif
    </div>

    <!-- Tombol Kembali -->
    <div class="space-y-2 pt-1">
        <a href="{{ route('courier.deliveries.index') }}"
            class="w-full bg-[#173628] hover:bg-[#10271c] active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                <path d="M15 18H9"/>
                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                <circle cx="17" cy="18" r="2"/>
                <circle cx="7" cy="18" r="2"/>
            </svg>
            <span>Kembali ke Daftar Pengiriman</span>
        </a>
        <a href="{{ route('courier.status.index') }}"
            class="js-status-reload-other w-full py-2.5 text-center block text-xs font-semibold text-gray-500 hover:text-gray-900 transition">
            Perbarui Pengiriman Lainnya
        </a>
    </div>
</div>
