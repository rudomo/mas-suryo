<?php

namespace App\Models;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Builder;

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
    /**
     * Kadaluarsa, dua cabang (satu ekspresi dalam kurung, aman dipakai dengan NOT atau AND):
     * - Penyerahan yang sudah selesai dan semua perangkatnya sudah ditarik atau dilaporkan hilang
     *   lewat BAST penarikan/surat kehilangan yang juga sudah selesai (yang draft masih bisa dihapus,
     *   jadi belum dihitung).
     * - Surat kehilangan yang sudah selesai dan semua perangkatnya sudah ditemukan kembali.
     * Satu sumber untuk filter, urutan, dan status(); untuk query di tabel basts tanpa alias.
     */
    public const SQL_KADALUARSA = "((basts.tipe = 'penyerahan' AND basts.closed_at IS NOT NULL "
        .'AND EXISTS (SELECT 1 FROM distribusi_barangs d WHERE d.bast_serah_id = basts.id) '
        .'AND NOT EXISTS (SELECT 1 FROM distribusi_barangs d2 LEFT JOIN basts k ON k.id = d2.bast_kembali_id '
        .'WHERE d2.bast_serah_id = basts.id AND (d2.bast_kembali_id IS NULL OR k.closed_at IS NULL))) '
        ."OR (basts.tipe = 'kehilangan' AND basts.closed_at IS NOT NULL "
        .'AND EXISTS (SELECT 1 FROM barang_hilangs h WHERE h.bast_id = basts.id) '
        .'AND NOT EXISTS (SELECT 1 FROM barang_hilangs h2 WHERE h2.bast_id = basts.id AND h2.aktif = 1)))';

    protected $fillable = [
     'tipe', 'nomor_bast', 'nomor_urut', 'nomor_sementara', 'perangkat_daerah_id', 'pic_id', 'user_id',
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
            'nomor_urut' => 'integer',
            'nomor_sementara' => 'boolean',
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

    /** Perangkat yang dilaporkan hilang pada surat kehilangan ini (tipe kehilangan). */
    public function hilangs(): HasMany
    {
        return $this->hasMany(BarangHilang::class);
    }

    /** Penarikan yang belum selesai: stay masih terbuka dan ditautkan lewat bast_tarik_id. */
    public function distribusiTarik(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'bast_tarik_id');
    }

    /**
     * Stay perangkat pada surat kehilangan, lewat barang_hilangs. Stay-nya baru ditutup
     * (bast_kembali_id) saat surat selesai, jadi selama draft hanya jalur ini yang menemukannya.
     */
    public function distribusiHilang(): HasManyThrough
    {
        return $this->hasManyThrough(DistribusiBarang::class, BarangHilang::class, 'bast_id', 'id', 'id', 'distribusi_barang_id');
    }

    /**
     * Baris barang pada dokumen ini, sesuai tipenya (untuk cetak BAST).
     * Catatan: kehilangan mengembalikan HasManyThrough; ->update() lewat relasi ini tidak dipakai.
     */
    public function lines(): HasMany|HasManyThrough
    {
        return match ($this->tipe) {
            // Sampai selesai stay-nya masih terbuka (bast_tarik_id); sesudahnya ditutup (bast_kembali_id).
            TipeBast::Penarikan => $this->closed_at !== null ? $this->distribusiKembali() : $this->distribusiTarik(),
            TipeBast::Kehilangan => $this->distribusiHilang(),
            default => $this->distribusiSerah(),
        };
    }
    /** Nomor untuk ditampilkan; null selama surat kehilangan belum bernomor (penanda sementara tidak pernah ditampilkan). */
    public function nomorTampil(): ?string
    {
        return $this->nomor_sementara ? null : $this->nomor_bast;
    }

    /** Sebutan dokumen untuk pesan, mis. "BAST 12/..." atau "Surat kehilangan (belum bernomor)". */
    public function sebutan(): string
    {
        if ($this->tipe === TipeBast::Kehilangan) {
            return 'Surat kehilangan '.($this->nomorTampil() ?? '(belum bernomor)');
        }

        return 'BAST '.$this->nomor_bast;
    }
    /** Selesai dan kadaluarsa (lihat SQL_KADALUARSA). */
    public function scopeKadaluarsa(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_KADALUARSA);
    }

    /** Selesai tetapi belum kadaluarsa. */
    public function scopeSelesaiAktif(Builder $query): Builder
    {
        return $query->whereNotNull('basts.closed_at')->whereRaw('NOT ('.self::SQL_KADALUARSA.')');
    }

    public function status(): StatusBast
    {
        if ($this->closed_at !== null && ($this->semuaDitarik() || $this->semuaDitemukan())) {
            return StatusBast::Kadaluarsa;
        }

        return $this->statusDasar();
    }

    /**
     * Status tanpa pemeriksaan kadaluarsa (tanpa query): draft, terunggah, atau selesai.
     * Cukup bila BAST pasti belum kadaluarsa, mis. BAST dari perangkat yang masih terpasang.
     */
    public function statusDasar(): StatusBast
    {
        return match (true) {
            $this->closed_at !== null => StatusBast::Selesai,
            $this->file_path !== null => StatusBast::Terunggah,
            default => StatusBast::Draft,
        };
    }

    /** Selesai atau kadaluarsa: BAST sudah dibekukan (hanya berkasnya yang boleh diganti). */
    public function sudahSelesai(): bool
    {
        return $this->closed_at !== null;
    }

    /** Draft atau terunggah: BAST belum selesai. */
    public function masihDraft(): bool
    {
        return ! $this->sudahSelesai();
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
        return $this->statusDasar() === StatusBast::Terunggah;
    }

    /** Unggah ulang setelah selesai (juga kadaluarsa); berkas lama masuk bast_file_logs. */
    public function bisaGantiFileSelesai(): bool
    {
        return $this->sudahSelesai();
    }

    public function bisaDiselesaikan(): bool
    {
        return $this->statusDasar() === StatusBast::Terunggah;
    }

    /**
     * Semua perangkat BAST penyerahan ini sudah ditarik lewat BAST penarikan yang selesai.
     * Memakai relasi yang sudah dimuat (distribusiSerah.bastKembali) bila ada, jika tidak 1 query.
     */
    private function semuaDitarik(): bool
    {
        if ($this->tipe !== TipeBast::Penyerahan) {
            return false;
        }

        if ($this->relationLoaded('distribusiSerah')) {
            $stays = $this->distribusiSerah;

            if ($stays->isNotEmpty() && $stays->every(fn (DistribusiBarang $s): bool => $s->relationLoaded('bastKembali'))) {
                return $stays->every(
                    fn (DistribusiBarang $s): bool => $s->bast_kembali_id !== null && $s->bastKembali?->closed_at !== null,
                );
            }
        }

        return static::query()->whereKey($this->getKey())->kadaluarsa()->exists();
    }
    /**
     * Semua perangkat surat kehilangan ini sudah ditemukan kembali (tidak ada baris hilang yang
     * masih aktif). Memakai relasi hilangs bila sudah dimuat, jika tidak 1 query.
     */
    private function semuaDitemukan(): bool
    {
        if ($this->tipe !== TipeBast::Kehilangan) {
            return false;
        }

        if ($this->relationLoaded('hilangs')) {
            return $this->hilangs->isNotEmpty()
                && $this->hilangs->every(fn (BarangHilang $h): bool => $h->aktif === null);
        }

        return static::query()->whereKey($this->getKey())->kadaluarsa()->exists();
    }
}
