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

            if (isset($nilai['tanggal'])) {
                $kolomTanggal = $bast->tipe === TipeBast::Penarikan ? 'tanggal_kembali' : 'tanggal_serah';
                $bast->lines()->update([$kolomTanggal => $nilai['tanggal']]);
            }

            return $bast;
        });
    }

    /**
     * Menghapus BAST draft atau terunggah; berkas yang sudah diunggah ikut dihapus dari disk.
     * Log penghapusan (satu baris per perangkat) satu-satunya jejak yang tersisa.
     *
     * - Penyerahan: baris barangnya dihapus dan barangnya kembali ke gudang.
     * - Penarikan: stay-nya dibuka kembali, barangnya kembali ke perangkat daerah dengan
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
     * Menghapus satu perangkat dari BAST penarikan draft atau terunggah: stay-nya dibuka kembali
     * dan barangnya kembali ke perangkat daerah dengan kondisi sebelum penarikan. Berkas yang
     * sudah diunggah ikut dihapus. Bila itu perangkat terakhir, BAST-nya ikut dihapus.
     *
     * @throws DistribusiException
     */
    public function hapusItemKembali(DistribusiBarang $stay, User $oleh, string $alasan): void
    {
        DB::transaction(function () use ($stay, $oleh, $alasan): void {
            if ($stay->bast_kembali_id === null) {
                throw new DistribusiException('Perangkat ini tidak berada pada BAST penarikan.');
            }

            $bast = $this->kunciDraft(Bast::query()->findOrFail($stay->bast_kembali_id));

            if ($bast->tipe !== TipeBast::Penarikan) {
                throw new DistribusiException('Perangkat ini tidak berada pada BAST penarikan.');
            }

            $stay = DistribusiBarang::query()->lockForUpdate()->find($stay->id);

            if (! $stay || (int) $stay->bast_kembali_id !== (int) $bast->id) {
                throw new DistribusiException('Perangkat ini tidak lagi berada pada BAST penarikan ini.');
            }

            $alasan = $this->bersihkan($alasan);

            if ($alasan === null) {
                throw new DistribusiException('Alasan penghapusan wajib diisi.');
            }

            // The last device: the BAST would be empty, so it goes too.
            if ($bast->distribusiKembali()->count() === 1) {
                $this->hapus($bast, $oleh, $alasan);

                return;
            }

            $masalah = $this->masalahBukaKembali($bast, $stay);

            if ($masalah !== []) {
                throw new DistribusiException(implode("\n", $masalah));
            }

            // The log first: it records the return data that bukaKembali() clears.
            $this->catatHapus(PerubahanPerangkat::HAPUS_ITEM, $bast, $stay, $oleh, $alasan);
            $this->bukaKembali($bast, $stay, $oleh);

            // Daftar perangkat berubah, jadi berkas yang sudah diunggah tidak lagi cocok.
            $this->berkas->hapusBerkasDraft($bast);
        });
    }

    /** @throws DistribusiException */
    private function hapusPenarikan(Bast $bast, User $oleh, ?string $alasan): void
    {
        $stays = $bast->distribusiKembali()->orderBy('id')->lockForUpdate()->get();

        $masalah = [];

        foreach ($stays as $stay) {
            $masalah = [...$masalah, ...$this->masalahBukaKembali($bast, $stay)];
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        foreach ($stays as $stay) {
            // The log first: it records the return data that bukaKembali() clears.
            $this->catatHapus(PerubahanPerangkat::HAPUS_BAST, $bast, $stay, $oleh, $alasan);
            $this->bukaKembali($bast, $stay, $oleh);
        }

        $this->berkas->hapusDiskSetelahCommit($bast->file_path);

        $bast->delete();
    }

    /**
     * Mengapa stay ini tidak boleh dibuka kembali (kosong = boleh): barangnya harus masih di
     * gudang, belum dipasang lagi, belum dihapus, dan kondisinya belum berubah sejak penarikan.
     *
     * @return list<string>
     */
    private function masalahBukaKembali(Bast $bast, DistribusiBarang $stay): array
    {
        $barang = Barang::withTrashed()->lockForUpdate()->find($stay->barang_id);

        if (! $barang) {
            return ['Perangkat tidak ditemukan.'];
        }

        $nama = $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')';

        if ($barang->trashed()) {
            return ["{$nama} sudah dihapus dari gudang."];
        }

        if ($barang->perangkat_daerah_id !== null
            || DistribusiBarang::query()->aktif()->where('barang_id', $barang->id)->exists()) {
            return ["{$nama} sudah dipasang kembali di perangkat daerah."];
        }

        if ((int) $barang->kondisi_id !== (int) $stay->kondisi_kembali_id) {
            return ["{$nama} kondisinya sudah berubah sejak penarikan."];
        }

        $baris = $this->barisPengembalian($bast, $stay);

        if ($baris !== null && RiwayatKondisi::query()
            ->where('barang_id', $barang->id)
            ->where('id', '>', $baris->id)
            ->exists()) {
            return ["{$nama} sudah memiliki riwayat kondisi baru sejak penarikan."];
        }

        return [];
    }

    /**
     * Membuka kembali stay yang ditutup BAST penarikan ini: barangnya kembali ke perangkat daerah
     * dengan kondisi sebelum penarikan. Bila kondisinya berubah saat penarikan, satu baris
     * riwayat penyeimbang ditulis (riwayat tidak pernah diubah atau dihapus).
     */
    private function bukaKembali(Bast $bast, DistribusiBarang $stay, User $oleh): void
    {
        $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($stay->barang_id);
        $baris = $this->barisPengembalian($bast, $stay);
        $kondisiSaatIni = $barang->kondisi_id;
        $kondisiAwal = $baris?->kondisi_sebelum_id ?? $kondisiSaatIni;

        if ($baris !== null) {
            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'kondisi_sebelum_id' => $kondisiSaatIni,
                'kondisi_sesudah_id' => $kondisiAwal,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => $stay->id,
                'catatan' => PenarikanService::AWALAN_CATATAN.$bast->nomor_bast.' dihapus',
            ]);
        }

        $barang->update([
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'kondisi_id' => $kondisiAwal,
        ]);

        $stay->update([
            'bast_kembali_id' => null,
            'tanggal_kembali' => null,
            'kondisi_kembali_id' => null,
            'aktif' => 1,
        ]);
    }

    /** Baris riwayat yang ditulis saat penarikan ini mengubah kondisi barang (null bila kondisinya tetap). */
    private function barisPengembalian(Bast $bast, DistribusiBarang $stay): ?RiwayatKondisi
    {
        return RiwayatKondisi::query()
            ->where('distribusi_barang_id', $stay->id)
            ->where('catatan', PenarikanService::AWALAN_CATATAN.$bast->nomor_bast)
            ->first();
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
