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
 * Siklus: draft (tanpa berkas) -> terunggah (draft dengan berkas bertanda tangan) -> selesai.
 * Draft dan terunggah boleh diedit dan dihapus; mengubah data BAST menghapus berkasnya.
 * Selesai membekukan BAST; hanya kolom berkas yang boleh berubah (unggah ulang), dan
 * berkas lamanya disimpan di bast_file_logs.
 * Data pihak dan PD adalah snapshot saat dibuat, bukan relasi hidup.
 * Pembekuan juga dijaga di booted(); update massal lewat query builder melewatinya,
 * jadi selalu ubah lewat model.
 */
class Bast extends Model
{
    /** Kolom berkas: satu-satunya yang boleh berubah pada BAST yang sudah selesai. */
    public const KOLOM_BERKAS = ['file_path', 'file_nama', 'file_mime', 'file_ukuran'];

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
            if ($bast->getOriginal('closed_at') === null) {
                return;
            }

            // BAST selesai: hanya kolom berkas (dan updated_at) yang boleh berubah.
            $diizinkan = [...self::KOLOM_BERKAS, 'updated_at'];

            if (array_diff(array_keys($bast->getDirty()), $diizinkan) !== []) {
                throw new \LogicException('BAST yang sudah selesai tidak dapat diubah.');
            }
        });

        static::deleting(function (Bast $bast): void {
            if ($bast->getOriginal('closed_at') !== null) {
                throw new \LogicException('BAST yang sudah selesai tidak dapat dihapus.');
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

    /** Petugas yang menyelesaikan (membekukan) BAST. */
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

    /** Berkas lama yang diganti setelah BAST selesai (hanya admin yang melihatnya). */
    public function fileLogs(): HasMany
    {
        return $this->hasMany(BastFileLog::class);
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
            $this->closed_at !== null => StatusBast::Selesai,
            $this->file_path !== null => StatusBast::Terunggah,
            default => StatusBast::Draft,
        };
    }

    /** Draft atau terunggah: BAST belum selesai. */
    public function masihDraft(): bool
    {
        return $this->status() !== StatusBast::Selesai;
    }

    /** Edit data pihak, tanggal, tempat, dan catatan. Menghapus berkas yang sudah diunggah. */
    public function bisaDiubah(): bool
    {
        return $this->masihDraft();
    }

    public function bisaDihapus(): bool
    {
        return $this->masihDraft();
    }

    /** Unggah berkas; di draft atau terunggah, berkas lama dihapus dari disk tanpa log. */
    public function bisaUnggahFile(): bool
    {
        return $this->masihDraft();
    }

    /** Hapus berkas (terunggah kembali menjadi draft). */
    public function bisaHapusFile(): bool
    {
        return $this->status() === StatusBast::Terunggah;
    }

    /** Unggah ulang setelah selesai; berkas lama masuk bast_file_logs. */
    public function bisaGantiFileSelesai(): bool
    {
        return $this->status() === StatusBast::Selesai;
    }

    public function bisaDiselesaikan(): bool
    {
        return $this->status() === StatusBast::Terunggah;
    }
}
