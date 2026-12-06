<?php

namespace App\Enums;

/** Status BAST, diturunkan dari file_path dan closed_at (tidak disimpan sebagai kolom). */
enum StatusBast: string
{
    case Draft = 'draft';
    case Terunggah = 'terunggah';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Terunggah => 'Dokumen terunggah',
            self::Selesai => 'Selesai',
        };
    }
}
