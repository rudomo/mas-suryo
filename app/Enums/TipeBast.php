<?php

namespace App\Enums;

enum TipeBast: string
{
    case Penyerahan = 'penyerahan';
    case Penarikan = 'penarikan';
    case Kehilangan = 'kehilangan';

    public function label(): string
    {
        return match ($this) {
            self::Penyerahan => 'Penyerahan',
            self::Penarikan => 'Penarikan',
            self::Kehilangan => 'Kehilangan',
        };
    }
}
