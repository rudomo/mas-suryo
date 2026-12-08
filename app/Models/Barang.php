<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu baris = satu unit perangkat fisik (non-consumable).
 *
 * perangkat_daerah_id NULL = masih di gudang utama. Kolom ini adalah cache dari
 * stay yang sedang aktif; ubah hanya lewat service distribusi, di dalam transaksi.
 */
class Barang extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kategori_barang_id', 'nama', 'serial', 'kode', 'tahun',
        'catatan', 'lokasi', 'kondisi_id', 'perangkat_daerah_id',
    ];

    protected function casts(): array
    {
        return ['tahun' => 'integer'];
    }

    public function kategoriBarang(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class);
    }

    public function kondisi(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class);
    }

    /** Lokasi saat ini; null berarti di gudang. */
    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function distribusiBarangs(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class);
    }

    /** Stay yang sedang terbuka (paling banyak satu). */
    public function distribusiAktif(): HasOne
    {
        return $this->hasOne(DistribusiBarang::class)->where('aktif', 1);
    }

    public function riwayatKondisis(): HasMany
    {
        return $this->hasMany(RiwayatKondisi::class);
    }

    /** Semua catatan kehilangan perangkat ini (termasuk yang sudah ditemukan). */
    public function hilangs(): HasMany
    {
        return $this->hasMany(BarangHilang::class);
    }

    /** Kehilangan yang masih terbuka (paling banyak satu). */
    public function hilangAktif(): HasOne
    {
        return $this->hasOne(BarangHilang::class)->where('aktif', 1);
    }

    public function scopeDiGudang(Builder $query): void
    {
        $query->whereNull('perangkat_daerah_id');
    }

    public function scopeTerdistribusi(Builder $query): void
    {
        $query->whereNotNull('perangkat_daerah_id');
    }

    public function isDiGudang(): bool
    {
        return $this->perangkat_daerah_id === null;
    }
}
