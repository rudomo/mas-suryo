<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perangkat dalam satu kejadian kehilangan.
 *
 * Hilang di PD     : bast_id, distribusi_barang_id dan perangkat_daerah_id terisi.
 * Hilang di gudang : ketiganya NULL (tanpa dokumen).
 * Masih hilang : aktif = 1, kolom ditemukan_* NULL
 * Ditemukan    : aktif = NULL, ditemukan_at / ditemukan_by / kondisi_ditemukan_id terisi
 */
class BarangHilang extends Model
{
    protected $fillable = [
        'barang_id', 'bast_id', 'distribusi_barang_id', 'perangkat_daerah_id', 'kondisi_sebelum_id',
        'tanggal_hilang', 'tempat_kejadian', 'kronologi', 'dicatat_by',
        'ditemukan_at', 'ditemukan_by', 'kondisi_ditemukan_id', 'catatan_ditemukan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_hilang' => 'date',
            'ditemukan_at' => 'date',
            'aktif' => 'integer',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public function bast(): BelongsTo
    {
        return $this->belongsTo(Bast::class);
    }

    public function distribusiBarang(): BelongsTo
    {
        return $this->belongsTo(DistribusiBarang::class);
    }

    /** PD tempat perangkat hilang; null berarti gudang. */
    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class)->withTrashed();
    }

    public function kondisiSebelum(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_sebelum_id');
    }

    public function kondisiDitemukan(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_ditemukan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_by');
    }

    public function penemu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditemukan_by');
    }

    /** Masih hilang (belum ditemukan). */
    public function scopeMasihHilang(Builder $query): void
    {
        $query->where('aktif', 1);
    }

    public function sudahDitemukan(): bool
    {
        return $this->ditemukan_at !== null;
    }

    public function hilangDiGudang(): bool
    {
        return $this->perangkat_daerah_id === null;
    }
}
