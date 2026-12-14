<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kode TERAKHIR yang dicetak pada satu proses cetak label: satu baris per proses cetak,
 * bukan satu baris per label. Dipakai untuk melanjutkan nomor urut berikutnya
 * (lihat KodeFormat::nomorBerikutnya()).
 * Hanya ditambah: jangan diubah atau dihapus.
 */
class Kode extends Model
{
    /** Hanya created_at (waktu cetak); baris tidak pernah diperbarui. */
    public const UPDATED_AT = null;

    protected $fillable = ['kode_format_id', 'nomor', 'kode', 'user_id'];

    protected function casts(): array
    {
        return ['nomor' => 'integer'];
    }

    public function kodeFormat(): BelongsTo
    {
        return $this->belongsTo(KodeFormat::class);
    }

    /** Petugas yang mencetak. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
