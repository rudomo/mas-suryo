<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log perubahan data perangkat terpasang (lokasi, koordinat, catatan) dan penghapusan draft.
 * Perubahan kondisi tetap di riwayat_kondisis. Hanya ditambah, tidak pernah diubah atau dihapus.
 */
class PerubahanPerangkat extends Model
{
    public const UBAH = 'ubah';

    public const HAPUS_ITEM = 'hapus_item';

    public const HAPUS_BAST = 'hapus_bast';

    /** Perangkat ditandai ditemukan selagi surat kehilangannya masih draft (dikeluarkan dari draft). */
    public const TEMUKAN_DRAFT = 'temukan_draft';

    protected $fillable = [
        'jenis', 'barang_id', 'perangkat_daerah_id', 'user_id',
        'bast_id', 'nomor_bast', 'distribusi_barang_id',
        'sebelum', 'sesudah', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'sebelum' => 'array',
            'sesudah' => 'array',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    /** Lokasi saat perubahan; null berarti di gudang. */
    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
