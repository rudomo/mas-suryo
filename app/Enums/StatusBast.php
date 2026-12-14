<?php

namespace App\Enums;

/**
 * Status BAST, diturunkan (tidak disimpan sebagai kolom): draft/terunggah dari file_path, selesai dari
 * closed_at, kadaluarsa dari BAST penyerahan selesai yang semua perangkatnya sudah ditarik.
 */
enum StatusBast: string
{
    case Draft = 'draft';
    case Terunggah = 'terunggah';
    case Selesai = 'selesai';
    case Kadaluarsa = 'kadaluarsa';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Terunggah => 'Ada dokumen',
            self::Selesai => 'Selesai',
            self::Kadaluarsa => 'Kadaluarsa',
        };
    }
}
