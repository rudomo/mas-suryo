<?php

namespace App\Enums;

enum TipeStok: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';
    case Koreksi = 'koreksi';

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Masuk',
            self::Keluar => 'Keluar',
            self::Koreksi => 'Koreksi',
        };
    }
}
