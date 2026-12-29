<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BarangHabisPakai extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode', 'kategori_barang_id', 'nama', 'satuan', 'minimal', 'jumlah', 'lokasi_simpan',
    ];

    protected function casts(): array
    {
        return [
            'minimal' => 'decimal:2',
            'jumlah' => 'decimal:2',
        ];
    }

    public function kategoriBarang(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class);
    }

    public function stokMutasis(): HasMany
    {
        return $this->hasMany(StokMutasi::class);
    }

    /** Habis (0), Menipis (<= minimal) atau Aman. Dihitung, tidak disimpan. */
    protected function status(): Attribute
    {
        return Attribute::get(function (): string {
            $jumlah = (float) $this->jumlah;

            return match (true) {
                $jumlah <= 0 => 'Habis',
                $jumlah <= (float) $this->minimal => 'Menipis',
                default => 'Aman',
            };
        });
    }
}
