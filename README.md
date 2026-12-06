# Toko Kelontong Mas Fadil

Aplikasi pengelolaan toko kelontong berbasis Laravel. Aplikasi mencakup pengelolaan produk dan stok, transaksi penjualan, pelanggan dan kasbon, pengantaran, serta ringkasan operasional.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- Composer
- PostgreSQL
- Node.js dan npm untuk aset frontend

## Instalasi lokal

1. Clone repository dan masuk ke direktori proyek.
2. Pasang dependency PHP:

   ```powershell
   composer install
   ```

3. Buat file konfigurasi lokal dari contoh:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Siapkan database PostgreSQL lokal, lalu sesuaikan `DB_CONNECTION` dan `DB_URL` di `.env`. Contoh:

   ```dotenv
   DB_CONNECTION=pgsql
   DB_URL=postgresql://postgres:password@127.0.0.1:5432/toko_kelontong
   ```

   Ganti nama pengguna, kata sandi, host, port, dan nama database sesuai konfigurasi lokal Anda.

5. Buat application key dan jalankan migrasi beserta data contoh:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

6. Pasang dan build aset frontend:

   ```powershell
   npm install
   npm run build
   ```

7. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

   Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

## Akun uji

Seeder menyediakan akun berikut. Kata sandi untuk semua akun adalah `password`.

| Peran | Email |
| --- | --- |
| Admin | `admin@tokomasadil.com` |
| Kasir | `kasir@tokomasadil.com` |
| Kurir | `kurir@tokomasadil.com` |

Akun dan kata sandi tersebut hanya untuk pengembangan lokal. Jangan gunakan pada lingkungan publik atau produksi; ganti kredensial sebelum aplikasi dibuka untuk pengguna lain.

## Data contoh

`php artisan migrate --seed` membuat akun untuk tiap peran, data produk dan pelanggan, serta transaksi dan data operasional contoh. Data seed ditujukan untuk pengembangan dan pengujian, bukan data asli mitra atau data produksi.

## Menjalankan pengujian

```powershell
php artisan test
```
