<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'notes',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Hasilkan inisial 2 huruf dari nama pelanggan.
     */
    public static function makeInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $words = array_values(array_filter($words, fn (string $word): bool => $word !== ''));

        if (count($words) === 0) {
            return 'PL';
        }

        if (count($words) === 1) {
            return strtoupper(mb_substr($words[0], 0, 2));
        }

        return strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
    }

    public function initials(): string
    {
        return self::makeInitials($this->name);
    }

    /**
     * Bersihkan format nomor telepon agar hanya berisi angka.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone)) ?? '';

        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * Format nomor telepon pelanggan untuk ditampilkan di antarmuka.
     */
    public static function formatPhone(?string $phone): string
    {
        if (! $phone) {
            return 'Tanpa No. HP';
        }

        if (preg_match('/^\d{10,13}$/', $phone) === 1) {
            return implode('-', str_split($phone, 4));
        }

        return $phone;
    }
}
