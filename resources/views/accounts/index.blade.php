<x-app-layout title="Akun Manager - {{ config('app.name', 'Toko Mas Adil') }}" active="lainnya">
    <div x-data="{
        showCreateModal: false,
        showResetModal: false,
        showDeleteModal: false,
        selectedUser: { id: null, name: '', email: '' },
        showCreatePass: false,
        showCreateConfirm: false,
        showResetPass: false,
        showResetConfirm: false,
        openReset(user) {
            this.selectedUser = user;
            this.showResetPass = false;
            this.showResetConfirm = false;
            this.showResetModal = true;
        },
        openDelete(user) {
            this.selectedUser = user;
            this.showDeleteModal = true;
        }
    }">
        <!-- Sticky Top Header -->
        <div class="py-3.5 px-4 lg:px-8 bg-white border-b border-gray-100 sticky top-0 z-20">
            <div class="max-w-6xl mx-auto w-full flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('lainnya') }}" class="w-8 h-8 rounded-full bg-gray-50 hover:bg-gray-100 flex items-center justify-center text-gray-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                    </a>
                    <div>
                        <h1 class="text-base font-bold text-gray-900 tracking-tight leading-tight">Akun Manager</h1>
                        <p class="text-[11px] text-gray-400">Kelola pegawai &amp; reset kata sandi</p>
                    </div>
                </div>

                <button type="button"
                        @click="showCreateModal = true"
                        class="px-3 py-2 rounded-xl bg-[#173628] hover:bg-[#11291e] active:scale-95 text-white text-xs font-semibold flex items-center gap-1.5 shadow-xs transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"/>
                        <path d="M12 5v14"/>
                    </svg>
                    <span>Tambah</span>
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-5 lg:px-8 lg:py-6 max-w-6xl mx-auto space-y-4 lg:space-y-5">
            <!-- Ringkasan Jumlah Akun -->
            <div class="grid grid-cols-3 gap-2.5">
                <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] text-center">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Admin</p>
                    <p class="text-lg font-extrabold text-[#173628] mt-0.5">{{ $accounts->filter(fn ($a) => $a->isAdmin())->count() }}</p>
                </div>
                <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] text-center">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Kasir</p>
                    <p class="text-lg font-extrabold text-sky-700 mt-0.5">{{ $accounts->filter(fn ($a) => $a->isKasir())->count() }}</p>
                </div>
                <div class="bg-white rounded-2xl p-3 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] text-center">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Kurir</p>
                    <p class="text-lg font-extrabold text-amber-700 mt-0.5">{{ $accounts->filter(fn ($a) => $a->isKurir())->count() }}</p>
                </div>
            </div>

            <!-- Daftar Akun -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @forelse ($accounts as $account)
                    @php
                        $isCurrentUser = $account->id === Auth::id();
                        $hasHistory = $account->sales_exists || $account->restocks_exists || $account->stock_movements_exists || $account->payments_exists;
                        $roleValue = $account->role instanceof \App\Enums\UserRole ? $account->role->value : $account->role;
                        $roleBadgeClass = match ($roleValue) {
                            'admin' => 'bg-emerald-100 text-emerald-800',
                            'kasir' => 'bg-sky-100 text-sky-800',
                            'kurir' => 'bg-amber-100 text-amber-800',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp

                    <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-[0_1px_4px_rgba(0,0,0,0.03)] space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-sm font-bold text-gray-900 truncate">{{ $account->name }}</h3>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $roleBadgeClass }}">
                                        {{ $roleValue }}
                                    </span>
                                    @if ($isCurrentUser)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600">
                                            Akun Anda
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $account->email }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-gray-50">
                            <button type="button"
                                    @click="openReset({ id: {{ $account->id }}, name: @js($account->name), email: @js($account->email) })"
                                    class="flex-1 py-2 px-3 rounded-xl bg-gray-50 hover:bg-[#eef5f0] text-gray-700 hover:text-[#173628] border border-gray-200/80 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                                <span>Reset Sandi</span>
                            </button>

                            @if ($isCurrentUser || $hasHistory)
                                <button type="button"
                                        disabled
                                        title="{{ $isCurrentUser ? 'Tidak dapat menghapus akun sendiri' : 'Akun sudah memiliki riwayat transaksi' }}"
                                        class="py-2 px-3 rounded-xl bg-gray-50 text-gray-300 border border-gray-100 text-xs font-semibold flex items-center justify-center gap-1 cursor-not-allowed">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"/>
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            @else
                                <button type="button"
                                        @click="openDelete({ id: {{ $account->id }}, name: @js($account->name), email: @js($account->email) })"
                                        class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 text-xs font-semibold flex items-center justify-center gap-1 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"/>
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 xl:col-span-3 bg-white rounded-2xl p-8 border border-gray-100 text-center text-gray-400">
                        <p class="text-xs font-semibold text-gray-600">Belum ada akun terdaftar.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Modal Tambah Akun -->
        <div x-show="showCreateModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-[2px]">
            <div @click.away="showCreateModal = false"
                 class="w-full max-w-[440px] bg-white rounded-3xl shadow-xl border border-gray-100 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Tambah Akun Baru</h2>
                        <p class="text-[11px] text-gray-500">Buat akun pegawai atau admin baru.</p>
                    </div>
                    <button type="button" @click="showCreateModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('accounts.store') }}" class="space-y-3.5">
                    @csrf

                    <div>
                        <label for="create_name" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">NAMA LENGKAP</label>
                        <input id="create_name" type="text" name="name" value="{{ old('name') }}" required
                               placeholder="Contoh: Budi Santoso"
                               class="block w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                    </div>

                    <div>
                        <label for="create_email" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">EMAIL</label>
                        <input id="create_email" type="email" name="email" value="{{ old('email') }}" required
                               placeholder="pegawai@tokomasadil.com"
                               class="block w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                    </div>

                    <div>
                        <label for="create_role" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">ROLE AKSES</label>
                        <select id="create_role" name="role" required
                                class="block w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role') === $role->value)>
                                    {{ ucfirst($role->value) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="create_password" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">KATA SANDI</label>
                        <div class="relative">
                            <input id="create_password" :type="showCreatePass ? 'text' : 'password'" name="password" required
                                   placeholder="Minimal 8 karakter"
                                   class="block w-full pl-3.5 pr-10 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                            <button type="button" @click="showCreatePass = !showCreatePass"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <span class="text-[10px] font-semibold" x-text="showCreatePass ? 'Tutup' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="create_password_confirmation" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">KONFIRMASI KATA SANDI</label>
                        <div class="relative">
                            <input id="create_password_confirmation" :type="showCreateConfirm ? 'text' : 'password'" name="password_confirmation" required
                                   placeholder="Ulangi kata sandi"
                                   class="block w-full pl-3.5 pr-10 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                            <button type="button" @click="showCreateConfirm = !showCreateConfirm"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <span class="text-[10px] font-semibold" x-text="showCreateConfirm ? 'Tutup' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="button" @click="showCreateModal = false"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-[#173628] hover:bg-[#11291e] text-white text-xs font-semibold transition">
                            Simpan Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Reset Password (Tanpa Password Lama) -->
        <div x-show="showResetModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-[2px]">
            <div @click.away="showResetModal = false"
                 class="w-full max-w-[440px] bg-white rounded-3xl shadow-xl border border-gray-100 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Reset Kata Sandi</h2>
                        <p class="text-[11px] text-gray-500">
                            Atur sandi baru untuk <span class="font-semibold text-gray-800" x-text="selectedUser.name"></span> tanpa sandi lama.
                        </p>
                    </div>
                    <button type="button" @click="showResetModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="`{{ url('/accounts') }}/${selectedUser.id}/reset-password`" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="reset_password" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">KATA SANDI BARU</label>
                        <div class="relative">
                            <input id="reset_password" :type="showResetPass ? 'text' : 'password'" name="password" required
                                   placeholder="Masukkan kata sandi baru"
                                   class="block w-full pl-3.5 pr-10 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                            <button type="button" @click="showResetPass = !showResetPass"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <span class="text-[10px] font-semibold" x-text="showResetPass ? 'Tutup' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="reset_password_confirmation" class="block text-[11px] font-semibold text-gray-700 uppercase tracking-wider mb-1">KONFIRMASI KATA SANDI BARU</label>
                        <div class="relative">
                            <input id="reset_password_confirmation" :type="showResetConfirm ? 'text' : 'password'" name="password_confirmation" required
                                   placeholder="Ulangi kata sandi baru"
                                   class="block w-full pl-3.5 pr-10 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#1a382b]/20 focus:border-[#1a382b]" />
                            <button type="button" @click="showResetConfirm = !showResetConfirm"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <span class="text-[10px] font-semibold" x-text="showResetConfirm ? 'Tutup' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="button" @click="showResetModal = false"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-[#173628] hover:bg-[#11291e] text-white text-xs font-semibold transition">
                            Reset Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Akun -->
        <div x-show="showDeleteModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-[2px]">
            <div @click.away="showDeleteModal = false"
                 class="w-full max-w-[400px] bg-white rounded-3xl shadow-xl border border-gray-100 p-6 space-y-4">
                <div class="space-y-1.5">
                    <h2 class="text-base font-bold text-gray-900">Hapus Akun?</h2>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Apakah Anda yakin ingin menghapus akun <span class="font-bold text-gray-800" x-text="selectedUser.name"></span> (<span x-text="selectedUser.email"></span>)? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <form method="POST" :action="`{{ url('/accounts') }}/${selectedUser.id}`" class="flex items-center gap-2 pt-2">
                    @csrf
                    @method('DELETE')

                    <button type="button" @click="showDeleteModal = false"
                            class="flex-1 py-2.5 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
