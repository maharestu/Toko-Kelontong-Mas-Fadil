@props([
    'customer' => null,
])

<div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_-2px_rgba(0,0,0,0.04)] space-y-3.5">
    <div>
        <label for="customer_name" class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
            Nama Pelanggan <span class="text-rose-600">*</span>
        </label>
        <input
            type="text"
            id="customer_name"
            name="name"
            value="{{ old('name', $customer?->name) }}"
            required
            maxlength="255"
            placeholder="Contoh: Bu Siti / Warung Pak Budi"
            class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition"
        >
        @error('name')
            <p class="js-field-error text-[11px] text-rose-600 font-medium mt-1" data-field-error="name">{{ $message }}</p>
        @else
            <p class="js-field-error hidden text-[11px] text-rose-600 font-medium mt-1" data-field-error="name"></p>
        @enderror
    </div>

    <div>
        <label for="customer_phone" class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
            No. HP / WhatsApp
        </label>
        <input
            type="text"
            id="customer_phone"
            name="phone"
            value="{{ old('phone', $customer?->phone) }}"
            maxlength="15"
            placeholder="Contoh: 081234567890"
            class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition"
        >
        @error('phone')
            <p class="js-field-error text-[11px] text-rose-600 font-medium mt-1" data-field-error="phone">{{ $message }}</p>
        @else
            <p class="js-field-error hidden text-[11px] text-rose-600 font-medium mt-1" data-field-error="phone"></p>
        @enderror
    </div>

    <div>
        <label for="customer_address" class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
            Alamat
        </label>
        <input
            type="text"
            id="customer_address"
            name="address"
            value="{{ old('address', $customer?->address) }}"
            maxlength="500"
            placeholder="Contoh: Jl. Melati No. 12"
            class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition"
        >
        @error('address')
            <p class="js-field-error text-[11px] text-rose-600 font-medium mt-1" data-field-error="address">{{ $message }}</p>
        @else
            <p class="js-field-error hidden text-[11px] text-rose-600 font-medium mt-1" data-field-error="address"></p>
        @enderror
    </div>

    <div>
        <label for="customer_notes" class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
            Catatan (Opsional)
        </label>
        <textarea
            id="customer_notes"
            name="notes"
            rows="3"
            maxlength="1000"
            placeholder="Batas limit kasbon atau preferensi pelanggan..."
            class="w-full bg-gray-50 border border-gray-200 focus:bg-white focus:border-[#173628] rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none resize-none transition"
        >{{ old('notes', $customer?->notes) }}</textarea>
        @error('notes')
            <p class="js-field-error text-[11px] text-rose-600 font-medium mt-1" data-field-error="notes">{{ $message }}</p>
        @else
            <p class="js-field-error hidden text-[11px] text-rose-600 font-medium mt-1" data-field-error="notes"></p>
        @enderror
    </div>
</div>
