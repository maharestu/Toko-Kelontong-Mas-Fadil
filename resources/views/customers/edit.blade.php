<x-app-layout :title="'Edit Kustomer - '.config('app.name')" active="customer">
    <div data-page="kasir-customers" class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-3xl mx-auto space-y-4 lg:space-y-5">
        <div>
            <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 hover:text-black mb-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Kembali ke Kustomer</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">Edit Data Kustomer</h1>
            <p class="text-xs text-gray-500 font-medium mt-0.5">Perbarui profil dan kontak {{ $customer->name }}.</p>
        </div>

        <form action="{{ route('customers.update', $customer) }}" method="POST" class="js-customer-form space-y-4">
            @csrf
            @method('PUT')

            @include('customers.partials.form-fields', ['customer' => $customer])

            <button type="submit"
                class="js-customer-submit-btn w-full bg-[#173628] hover:bg-[#10271c] disabled:opacity-60 active:scale-[0.99] text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-xs transition cursor-pointer">
                Simpan Perubahan
            </button>
        </form>
    </div>
</x-app-layout>
