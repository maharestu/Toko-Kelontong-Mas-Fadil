<?php

namespace Database\Seeders;

use App\Models\CapitalExpense;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CapitalExpenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        if (! $admin) {
            return;
        }

        // Bersihkan kategori lama yang sudah tidak dipakai
        CapitalExpense::whereIn('category', ['Sewa Tempat', 'Gaji Karyawan'])->delete();

        $now = Carbon::now();

        $entries = [
            // Modal Masuk
            [
                'type' => 'modal',
                'source_account' => 'Rekening Bank',
                'category' => 'Modal Awal',
                'title' => 'Modal Awal Toko',
                'amount' => 10000000,
                'recorded_at' => $now->copy()->subDays(45)->setTime(8, 0),
                'notes' => 'Modal awal pembukaan dan pengisian stok awal Toko Mas Adil.',
            ],
            [
                'type' => 'modal',
                'source_account' => 'Kas Pribadi',
                'category' => 'Tambah Modal',
                'title' => 'Tambahan Modal Stok Sembako',
                'amount' => 5000000,
                'recorded_at' => $now->copy()->subDays(15)->setTime(9, 15),
                'notes' => 'Tambahan modal untuk belanja mingguan sembako dan stok gudang.',
            ],
            [
                'type' => 'modal',
                'source_account' => 'Kas Laci Toko',
                'category' => 'Tambah Modal',
                'title' => 'Suntikan Modal Akhir Bulan',
                'amount' => 2500000,
                'recorded_at' => $now->copy()->subDays(3)->setTime(10, 30),
                'notes' => 'Suntikan modal tambahan persiapan stok akhir bulan.',
            ],

            // Pengeluaran Operasional
            [
                'type' => 'pengeluaran',
                'source_account' => 'Kas Laci Toko',
                'category' => 'Listrik & Air',
                'title' => 'Token Listrik & Air PDAM',
                'amount' => 250000,
                'recorded_at' => $now->copy()->subDays(10)->setTime(14, 20),
                'notes' => 'Pembayaran token listrik freezer/lampu toko dan tagihan PDAM.',
            ],
            [
                'type' => 'pengeluaran',
                'source_account' => 'Kas Laci Toko',
                'category' => 'Operasional/Kemasan',
                'title' => 'Perlengkapan Bungkus & Plastik',
                'amount' => 185000,
                'recorded_at' => $now->copy()->subDay()->setTime(8, 30),
                'notes' => 'Pembelian perlengkapan bungkus harian warung (kantong kresek, karet gelang).',
            ],
            [
                'type' => 'pengeluaran',
                'source_account' => 'Kas Laci Toko',
                'category' => 'Lainnya',
                'title' => 'Biaya Kebersihan & Keamanan Lingkungan',
                'amount' => 100000,
                'recorded_at' => $now->copy()->subDays(6)->setTime(12, 0),
                'notes' => 'Iuran kebersihan sampah pasar dan keamanan rutin bulanan.',
            ],
        ];

        foreach ($entries as $data) {
            CapitalExpense::updateOrCreate(
                [
                    'title' => $data['title'],
                    'type' => $data['type'],
                ],
                [
                    'user_id' => $admin->id,
                    'source_account' => $data['source_account'],
                    'category' => $data['category'],
                    'amount' => $data['amount'],
                    'recorded_at' => $data['recorded_at'],
                    'notes' => $data['notes'],
                ]
            );
        }
    }
}
