<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Menunggu = 'menunggu';
    case Diantar = 'diantar';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'DISIAPKAN',
            self::Diantar => 'DIANTAR',
            self::Selesai => 'TERKIRIM',
            self::Dibatalkan => 'GAGAL',
        };
    }

    public function filterKey(): string
    {
        return match ($this) {
            self::Menunggu => 'disiapkan',
            self::Diantar => 'diantar',
            self::Selesai => 'terkirim',
            self::Dibatalkan => 'gagal',
        };
    }
}
