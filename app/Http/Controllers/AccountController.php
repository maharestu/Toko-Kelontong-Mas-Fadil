<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna untuk dikelola oleh Admin.
     */
    public function index(): View
    {
        $accounts = User::query()
            ->withExists(['sales', 'restocks', 'stockMovements', 'payments'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'kasir' THEN 2 WHEN 'kurir' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('accounts.index', [
            'accounts' => $accounts,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Tambah akun pegawai/admin baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('accounts.index')
            ->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    /**
     * Reset kata sandi akun oleh Admin tanpa perlu memasukkan kata sandi lama.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('accounts.index')
            ->with('success', "Kata sandi untuk akun {$user->name} berhasil direset.");
    }

    /**
     * Hapus akun pengguna dengan proteksi diri sendiri dan integritas riwayat transaksi.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $hasHistory = $user->sales()->exists()
            || $user->restocks()->exists()
            || $user->stockMovements()->exists()
            || $user->payments()->exists();

        if ($hasHistory) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi atau aktivitas.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('accounts.index')
            ->with('success', "Akun {$name} berhasil dihapus.");
    }
}
