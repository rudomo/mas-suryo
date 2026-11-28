<?php

namespace App\Models;

use App\Enums\TipeBast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header dokumen BAST. Baris barangnya adalah DistribusiBarang:
 * - penyerahan: stay dengan bast_serah_id = BAST ini
 * - penarikan : stay dengan bast_kembali_id = BAST ini
 */
class Bast extends Model
{
    protected $fillable = [
        'tipe', 'nomor_bast', 'perangkat_daerah_id', 'pic_id', 'user_id',
        'tanggal', 'tempat', 'file_path', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeBast::class,
            'tanggal' => 'date',
        ];
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(Pic::class);
    }

    /** Petugas Kominfo yang membuat BAST (Pihak Kesatu). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function distribusiSerah(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'bast_serah_id');
    }

    public function distribusiKembali(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'bast_kembali_id');
    }

    /** Baris barang pada dokumen ini, sesuai tipenya (untuk cetak BAST). */
    public function lines(): HasMany
    {
        return $this->tipe === TipeBast::Penarikan
            ? $this->distribusiKembali()
            : $this->distribusiSerah();
    }
}
