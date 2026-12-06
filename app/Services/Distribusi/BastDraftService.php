<?php

namespace App\Services\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use App\Models\User;
use App\Models\PerubahanPerangkat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// use Illuminate\Support\Str;

class BastDraftService
{
    /** Kolom teks BAST yang boleh diedit saat draft; nilainya nama tampil bila wajib diisi (null = boleh kosong). */
    private const KOLOM_TEKS = [
        'tempat' => null,
        'catatan' => null,
    ];

    public function __construct(private readonly BastFileService $berkas)
    {
    }

    /**
     * Mengubah BAST draft atau terunggah. Hanya kunci yang dikirim yang diubah: tempat, catatan,
     * tanggal, user_id (Pihak Kesatu: pengguna berperan admin atau teknisi) dan pic_id (Pihak Kedua:
     * PIC dari PD yang sama). Nama, NIP, dan jabatan kedua pihak tidak pernah diketik; selalu
     * disalin dari data pengguna/PIC saat disimpan, jadi menyimpan ulang memperbarui salinannya.
     * Data barang (lokasi, koordinat) diubah dari halaman Perangkat Terpasang. Tanggal BAST yang
     * berubah ikut mengubah tanggal serah/kembali pada barangnya.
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
     * Menghapus BAST draft atau terunggah (penyerahan): baris barangnya dihapus dan barangnya
     * kembali ke gudang; berkas yang sudah diunggah ikut dihapus dari disk.
     * Log penghapusan (satu baris per perangkat) satu-satunya jejak yang tersisa.
     *
     * @throws DistribusiException
     */
    public function hapus(Bast $bast, User $oleh, ?string $alasan = null): void
    {
        DB::transaction(function () use ($bast, $oleh, $alasan): void {
            $bast = $this->kunciDraft($bast);

            if ($bast->tipe !== TipeBast::Penyerahan) {
                throw new DistribusiException('Penghapusan draft BAST penarikan belum tersedia.');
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
     * Menghapus satu perangkat dari BAST draft atau terunggah: barangnya kembali ke gudang
     * (kondisinya tetap). Berkas yang sudah diunggah ikut dihapus. Bila itu perangkat terakhir,
     * BAST-nya ikut dihapus.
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

    private function catatHapus(string $jenis, Bast $bast, DistribusiBarang $stay, User $oleh, ?string $alasan): void
    {
        PerubahanPerangkat::create([
            'jenis' => $jenis,
            'barang_id' => $stay->barang_id,
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'user_id' => $oleh->id,
            'bast_id' => $bast->id,
            'nomor_bast' => $bast->nomor_bast,
            'distribusi_barang_id' => $stay->id,
            'sebelum' => [
                'lokasi_penempatan' => $stay->lokasi_penempatan,
                'long_lat' => $stay->long_lat,
                'catatan' => $stay->catatan,
                'tanggal_serah' => $stay->tanggal_serah?->toDateString(),
            ],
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

        if ($segar->status() === StatusBast::Selesai) {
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
