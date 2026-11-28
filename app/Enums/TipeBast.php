<?php

namespace App\Enums;

enum TipeBast: string
{
    case Penyerahan = 'penyerahan';
    case Penarikan = 'penarikan';

    public function label(): string
    {
        return match ($this) {
            self::Penyerahan => 'Penyerahan',
            self::Penarikan => 'Penarikan',
        };
    }
}
