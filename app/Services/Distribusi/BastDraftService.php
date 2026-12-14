<?php

namespace App\Services\Distribusi;

// use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerubahanPerangkat;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BastDraftService
{
    /** Kolom teks BAST yang boleh diedit saat draft; nilainya nama tampil bila wajib diisi (null = boleh kosong). */
    private const KOLOM_TEKS = [
        'tempat' => null,
        'catatan' => null,
    ];

    public function __construct(
        private readonly BastFileService $berkas,
        private readonly SuratKehilanganService $kehilangan,
    ) {
    }

    /**
     * Mengubah BAST draft atau terunggah (penyerahan maupun penarikan). Hanya kunci yang dikirim
     * yang diubah: tempat, catatan, tanggal, user_id (Pihak Kesatu: pengguna berperan admin atau
     * teknisi) dan pic_id (Pihak Kedua: PIC dari PD yang sama). Nama, NIP, dan jabatan kedua
     * pihak tidak pernah diketik; selalu disalin dari data pengguna/PIC saat disimpan, jadi
     * menyimpan ulang memperbarui salinannya. Tanggal BAST yang berubah ikut mengubah tanggal
     * serah (penyerahan) atau tanggal kembali (penarikan) pada barangnya; tanggal penarikan
     * tidak boleh sebelum tanggal serah perangkatnya.
     *
     * Bila ada data yang benar-benar berubah, berkas yang sudah diunggah dihapus (disk, tanpa log)
     * karena tidak lagi cocok dengan datanya. Menyimpan tanpa perubahan mempertahankan berkas.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function perbarui(Bast $bast, array $data): Bast
    {
        return DB::transaction(function () use ($bast, $data): Bast {
            $bast = $this->kunciDraft($bast);

            if ($bast->tipe === TipeBast::Kehilangan) {
                // Surat kehilangan: tanpa Pihak Kesatu, stay tidak disentuh; lihat SuratKehilanganService.
                if ($this->kehilangan->perbarui($bast, $data)) {
                    $this->berkas->hapusBerkasDraft($bast);
                }

                return $bast;
            }

            $nilai = [];

            // Pihak Kesatu. Keeping the current one is always allowed, even if the role was removed.
            if (isset($data['user_id'])) {
                $ganti = (int) $data['user_id'] !== (int) $bast->user_id;
                $petugas = User::query()->find($data['user_id']);

                if (! $petugas || ($ganti && ! $petugas->hasAnyRole(['admin', 'teknisi']))) {
                    throw new DistribusiException('Pihak Kesatu harus pengguna dengan peran admin atau teknisi.');
                }

                $nilai['user_id'] = $petugas->id;
                $nilai['pihak_satu_nama'] = $petugas->name;
                $nilai['pihak_satu_nip'] = $petugas->nip;
                $nilai['pihak_satu_jabatan'] = $petugas->jabatan;
            }

            // Pihak Kedua.
            if (isset($data['pic_id'])) {
                $ganti = (int) $data['pic_id'] !== (int) $bast->pic_id;
                // Deactivated (soft-deleted) PICs are not found.
                $pic = Pic::query()->with('user')->find($data['pic_id']);

                if ($ganti && (! $pic || (int) $pic->perangkat_daerah_id !== (int) $bast->perangkat_daerah_id)) {
                    throw new DistribusiException('PIC tidak aktif atau bukan PIC dari perangkat daerah BAST ini.');
                }

                // The PIC already on this BAST may have been deactivated since; then the old copy stays.
                if ($pic) {
                    $nilai['pic_id'] = $pic->id;
                    $nilai['pihak_dua_nama'] = $pic->user->name;
                    $nilai['pihak_dua_nip'] = $pic->nip ?: $pic->user->nip;
                    $nilai['pihak_dua_jabatan'] = $pic->jabatan ?: $pic->user->jabatan;
                }
            }

            foreach (self::KOLOM_TEKS as $kolom => $wajib) {
                if (! array_key_exists($kolom, $data)) {
                    continue;
                }

                $nilai[$kolom] = $this->bersihkan($data[$kolom]);

                if ($wajib !== null && $nilai[$kolom] === null) {
                    throw new DistribusiException("{$wajib} wajib diisi.");
                }
            }

            if (array_key_exists('tanggal', $data)) {
                $nilai['tanggal'] = Carbon::parse($data['tanggal'])->toDateString();

                if ($bast->tipe === TipeBast::Penarikan) {
                    $serahTerakhir = $bast->lines()->max('tanggal_serah');

                    if ($serahTerakhir !== null && $nilai['tanggal'] < Carbon::parse($serahTerakhir)->toDateString()) {
                        throw new DistribusiException(
                            'Tanggal penarikan tidak boleh sebelum tanggal serah perangkat ('
                            .Carbon::parse($serahTerakhir)->format('d-m-Y').').',
                        );
                    }
                }
            }

            $bast->update($nilai);

            // Data berubah: berkas yang sudah diunggah tidak lagi cocok, jadi dihapus.
            if ($bast->wasChanged()) {
                $this->berkas->hapusBerkasDraft($bast);
            }

            // Penyerahan: tanggal serah perangkat ikut berubah. Penarikan: stay-nya masih terbuka dan
            // tanggal kembalinya baru diisi saat BAST selesai (dari tanggal BAST).
            if (isset($nilai['tanggal']) && $bast->tipe === TipeBast::Penyerahan) {
                $bast->distribusiSerah()->update(['tanggal_serah' => $nilai['tanggal']]);
            }
            return $bast;
        });
    }

    /**
     * Menghapus BAST draft atau terunggah; berkas yang sudah diunggah ikut dihapus dari disk.
     * Log penghapusan (satu baris per perangkat) satu-satunya jejak yang tersisa.
     *
     * - Penyerahan: baris barangnya dihapus dan barangnya kembali ke gudang.
     * - Penarikan: perangkatnya dilepas dari BAST dan tetap terpasang di perangkat daerah.
     *   kondisi sebelum penarikan (dengan baris riwayat penyeimbang bila kondisinya berubah saat
     *   penarikan). Ditolak bila perangkat sudah berubah sejak penarikan.
     *
     * @throws DistribusiException
     */
    public function hapus(Bast $bast, User $oleh, ?string $alasan = null): void
    {
        DB::transaction(function () use ($bast, $oleh, $alasan): void {
            $bast = $this->kunciDraft($bast);
            if ($bast->tipe === TipeBast::Kehilangan) {
                $this->berkas->hapusDiskSetelahCommit($this->kehilangan->hapus($bast, $oleh, $this->bersihkan($alasan)));

                return;
            }
            if ($bast->tipe === TipeBast::Penarikan) {
                $this->hapusPenarikan($bast, $oleh, $this->bersihkan($alasan));

                return;
            }

            $stays = $bast->distribusiSerah()->lockForUpdate()->get();

            if ($stays->contains(fn (DistribusiBarang $stay): bool => $stay->bast_kembali_id !== null)) {
                throw new DistribusiException('BAST ini tidak dapat dihapus karena sebagian barangnya sudah ditarik lewat BAST penarikan.');
            }

            if (RiwayatKondisi::query()->whereIn('distribusi_barang_id', $stays->pluck('id'))->exists()) {
                throw new DistribusiException('BAST ini tidak dapat dihapus karena sudah ada riwayat kondisi yang tercatat pada barangnya.');
            }

            $alasan = $this->bersihkan($alasan);

            foreach ($stays as $stay) {
                $this->catatHapus(PerubahanPerangkat::HAPUS_BAST, $bast, $stay, $oleh, $alasan);
            }

            Barang::withTrashed()
                ->whereIn('id', $stays->pluck('barang_id'))
                ->update(['perangkat_daerah_id' => null]);

            $this->berkas->hapusDiskSetelahCommit($bast->file_path);

            $bast->distribusiSerah()->delete();
            $bast->delete();
        });
    }

    /**
     * Menghapus satu perangkat dari BAST penyerahan draft atau terunggah: barangnya kembali ke
     * gudang (kondisinya tetap). Berkas yang sudah diunggah ikut dihapus. Bila itu perangkat
     * terakhir, BAST-nya ikut dihapus.
     *
     * @throws DistribusiException
     */
    public function hapusItem(DistribusiBarang $stay, User $oleh, string $alasan): void
    {
        DB::transaction(function () use ($stay, $oleh, $alasan): void {
            // Same lock order as hapus(): BAST first, then its rows.
            $bast = $this->kunciDraft(Bast::query()->findOrFail($stay->bast_serah_id));
            $stay = DistribusiBarang::query()->lockForUpdate()->find($stay->id);

            if (! $stay || ! $stay->isAktif()) {
                throw new DistribusiException('Perangkat ini tidak lagi terpasang.');
            }

            $alasan = $this->bersihkan($alasan);

            if ($alasan === null) {
                throw new DistribusiException('Alasan penghapusan wajib diisi.');
            }

            // The last device: the BAST would be empty, so it goes too.
            if ($bast->distribusiSerah()->count() === 1) {
                $this->hapus($bast, $oleh, $alasan);

                return;
            }

            if (RiwayatKondisi::query()->where('distribusi_barang_id', $stay->id)->exists()) {
                throw new DistribusiException('Perangkat ini tidak dapat dihapus karena sudah ada riwayat kondisi yang tercatat padanya.');
            }

            Barang::withTrashed()->whereKey($stay->barang_id)->update(['perangkat_daerah_id' => null]);

            $this->catatHapus(PerubahanPerangkat::HAPUS_ITEM, $bast, $stay, $oleh, $alasan);

            $stay->delete();

            // Daftar perangkat berubah, jadi berkas yang sudah diunggah tidak lagi cocok.
            $this->berkas->hapusBerkasDraft($bast);
        });
    }

    /**
     * Mengeluarkan satu perangkat dari BAST penarikan draft atau terunggah: tautan bast_tarik_id
     * dilepas, perangkatnya tetap terpasang di perangkat daerah (tidak ada yang berubah padanya).
     * Berkas yang sudah diunggah ikut dihapus. Bila itu perangkat terakhir, BAST-nya ikut dihapus.
     *
     * @throws DistribusiException
     */
    public function hapusItemKembali(DistribusiBarang $stay, User $oleh, string $alasan): void
    {
        DB::transaction(function () use ($stay, $oleh, $alasan): void {
            if ($stay->bast_tarik_id === null) {
                throw new DistribusiException('Perangkat ini tidak berada pada BAST penarikan.');
            }

            $bast = $this->kunciDraft(Bast::query()->findOrFail($stay->bast_tarik_id));

            if ($bast->tipe !== TipeBast::Penarikan) {
                throw new DistribusiException('Perangkat ini tidak berada pada BAST penarikan.');
            }

            $stay = DistribusiBarang::query()->lockForUpdate()->find($stay->id);

            if (! $stay || (int) $stay->bast_tarik_id !== (int) $bast->id) {
                throw new DistribusiException('Perangkat ini tidak lagi berada pada BAST penarikan ini.');
            }

            $alasan = $this->bersihkan($alasan);

            if ($alasan === null) {
                throw new DistribusiException('Alasan penghapusan wajib diisi.');
            }

            // The last device: the BAST would be empty, so it goes too.
            if ($bast->distribusiTarik()->count() === 1) {
                $this->hapus($bast, $oleh, $alasan);

                return;
            }

            $this->catatHapus(PerubahanPerangkat::HAPUS_ITEM, $bast, $stay, $oleh, $alasan);
            $stay->update(['bast_tarik_id' => null]);

            // Daftar perangkat berubah, jadi berkas yang sudah diunggah tidak lagi cocok.
            $this->berkas->hapusBerkasDraft($bast);
        });
    }

    /** Menghapus BAST penarikan draft/terunggah: semua perangkatnya dilepas, tetap terpasang. */
    private function hapusPenarikan(Bast $bast, User $oleh, ?string $alasan): void
    {
        $stays = $bast->distribusiTarik()->orderBy('id')->lockForUpdate()->get();

        foreach ($stays as $stay) {
            $this->catatHapus(PerubahanPerangkat::HAPUS_BAST, $bast, $stay, $oleh, $alasan);
            $stay->update(['bast_tarik_id' => null]);
        }

        $this->berkas->hapusDiskSetelahCommit($bast->file_path);

        $bast->delete();
    }

    private function catatHapus(string $jenis, Bast $bast, DistribusiBarang $stay, User $oleh, ?string $alasan): void
    {
        $sebelum = [
            'lokasi_penempatan' => $stay->lokasi_penempatan,
            'long_lat' => $stay->long_lat,
            'catatan' => $stay->catatan,
            'tanggal_serah' => $stay->tanggal_serah?->toDateString(),
        ];

        if ($bast->tipe === TipeBast::Penarikan) {
            $sebelum['tanggal_kembali'] = $stay->tanggal_kembali?->toDateString();
            $sebelum['kondisi_kembali'] = Kondisi::query()->whereKey($stay->kondisi_kembali_id)->value('kondisi');
        }

        PerubahanPerangkat::create([
            'jenis' => $jenis,
            'barang_id' => $stay->barang_id,
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'user_id' => $oleh->id,
            'bast_id' => $bast->id,
            'nomor_bast' => $bast->nomor_bast,
            'distribusi_barang_id' => $stay->id,
            'sebelum' => $sebelum,
            'sesudah' => null,
            'catatan' => $alasan,
        ]);
    }

    /**
     * Mengunci baris BAST dan membaca ulang statusnya, supaya unggah atau penyelesaian yang
     * terjadi bersamaan tidak terlewat. Draft dan terunggah boleh; selesai ditolak.
     *
     * @throws DistribusiException
     */
    private function kunciDraft(Bast $bast): Bast
    {
        $segar = Bast::query()->lockForUpdate()->find($bast->id);

        if (! $segar) {
            throw new DistribusiException('BAST tidak ditemukan.');
        }

        if ($segar->sudahSelesai()) {
            throw new DistribusiException('BAST yang sudah selesai tidak dapat diubah atau dihapus.');
        }

        return $segar;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
