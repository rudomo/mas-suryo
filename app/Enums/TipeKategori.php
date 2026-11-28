<?php

namespace App\Enums;

enum TipeKategori: string
{
    case Consumable = 'consumable';
    case NonConsumable = 'non_consumable';

    public function label(): string
    {
        return match ($this) {
            self::Consumable => 'Barang Habis Pakai',
            self::NonConsumable => 'Perangkat',
        };
    }
}
