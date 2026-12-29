<?php

namespace App\Models;

use App\Enums\TipeBast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu barang berada di satu Perangkat Daerah, dari penyerahan sampai penarikan.
 *
 * Terbuka : aktif = 1, bast_kembali_id / tanggal_kembali / kondisi_kembali_id NULL
 * Selesai : aktif = NULL, ketiga kolom tersebut terisi
 */
class DistribusiBarang extends Model
{
    protected $fillable = [
        'barang_id', 'perangkat_daerah_id', 'bast_serah_id', 'bast_kembali_id', 'bast_tarik_id',
        'tanggal_serah', 'tanggal_kembali', 'lokasi_penempatan', 'long_lat',
        'kondisi_serah_id', 'kondisi_kembali_id', 'catatan', 'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_serah' => 'date',
            'tanggal_kembali' => 'date',
            'aktif' => 'integer',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function bastSerah(): BelongsTo
    {
        return $this->belongsTo(Bast::class, 'bast_serah_id');
    }

    public function bastKembali(): BelongsTo
    {
        return $this->belongsTo(Bast::class, 'bast_kembali_id');
    }

    public function kondisiSerah(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_serah_id');
    }

    public function kondisiKembali(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class, 'kondisi_kembali_id');
    }

    public function riwayatKondisis(): HasMany
    {
        return $this->hasMany(RiwayatKondisi::class);
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', 1);
    }

    public function isAktif(): bool
    {
        return $this->aktif === 1;
    }

    /** BAST penarikan (draft/terunggah) yang memuat stay ini selagi stay-nya masih terbuka. */
    public function bastTarik(): BelongsTo
    {
        return $this->belongsTo(Bast::class, 'bast_tarik_id');
    }

    /**
     * BAST penarikan stay ini: yang sudah selesai (bast_kembali_id) atau yang masih draft/terunggah
     * (bast_tarik_id). Memakai relasi bastKembali dan bastTarik yang sudah dimuat.
     */
    public function bastPenarikan(): ?Bast
    {
        $kembali = $this->bastKembali;

        return $kembali?->tipe === TipeBast::Penarikan ? $kembali : $this->bastTarik;
    }
}
