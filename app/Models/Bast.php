<?php

namespace App\Models;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header dokumen BAST. Baris barangnya adalah DistribusiBarang:
 * - penyerahan: stay dengan bast_serah_id = BAST ini
 * - penarikan : stay dengan bast_kembali_id = BAST ini
 *
 * Siklus: draft (data pihak dan PD boleh diedit, boleh dihapus) -> berkas bertanda tangan
 * diunggah (tidak boleh diedit atau dihapus; berkas boleh dihapus) -> ditutup (dibekukan).
 * Data pihak dan PD adalah snapshot saat dibuat, bukan relasi hidup.
 * Pembekuan juga dijaga di booted(); update massal lewat query builder melewatinya,
 * jadi selalu ubah lewat model.
 */
class Bast extends Model
{
    protected $fillable = [
        'tipe', 'nomor_bast', 'perangkat_daerah_id', 'pic_id', 'user_id',
        'tanggal', 'tempat', 'file_path', 'catatan',
        'pihak_satu_nama', 'pihak_satu_nip', 'pihak_satu_jabatan',
        'pihak_dua_nama', 'pihak_dua_nip', 'pihak_dua_jabatan',
        'perangkat_daerah_nama',
        'file_nama', 'file_mime', 'file_ukuran',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeBast::class,
            'tanggal' => 'date',
            'file_ukuran' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Bast $bast): void {
            if ($bast->getOriginal('closed_at') !== null) {
                throw new \LogicException('BAST yang sudah ditutup tidak dapat diubah.');
            }
        });

        static::deleting(function (Bast $bast): void {
            if ($bast->getOriginal('file_path') !== null || $bast->getOriginal('closed_at') !== null) {
                throw new \LogicException('Hanya BAST berstatus draft yang dapat dihapus.');
            }
        });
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

    /** Petugas yang menutup (membekukan) BAST. */
    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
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

    public function status(): StatusBast
    {
        return match (true) {
            $this->closed_at !== null => StatusBast::Ditutup,
            $this->file_path !== null => StatusBast::Terunggah,
            default => StatusBast::Draft,
        };
    }

    /** Edit data pihak, PD, tanggal, tempat, dan catatan. */
    public function bisaDiubah(): bool
    {
        return $this->status() === StatusBast::Draft;
    }

    public function bisaDihapus(): bool
    {
        return $this->status() === StatusBast::Draft;
    }

    public function bisaUnggahFile(): bool
    {
        return $this->status() === StatusBast::Draft;
    }

    /** Hapus berkas (untuk mengganti berkas atau mengedit data lagi). */
    public function bisaHapusFile(): bool
    {
        return $this->status() === StatusBast::Terunggah;
    }

    public function bisaDitutup(): bool
    {
        return $this->status() === StatusBast::Terunggah;
    }
}
