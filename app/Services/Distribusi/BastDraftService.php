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

    /**
     * Mengubah BAST draft. Hanya kunci yang dikirim yang diubah: tempat, catatan, tanggal,
     * user_id (Pihak Kesatu: pengguna berperan admin atau teknisi) dan pic_id (Pihak Kedua:
     * PIC dari PD yang sama). Nama, NIP, dan jabatan kedua pihak tidak pernah diketik; selalu
     * disalin dari data pengguna/PIC saat disimpan, jadi menyimpan ulang memperbarui salinannya.
     * Data barang (lokasi, koordinat) diubah dari halaman Perangkat Terpasang. Tanggal BAST yang
     * berubah ikut mengubah tanggal serah/kembali pada barangnya.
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

            if (isset($nilai['tanggal'])) {
                $kolomTanggal = $bast->tipe === TipeBast::Penarikan ? 'tanggal_kembali' : 'tanggal_serah';
                $bast->lines()->update([$kolomTanggal => $nilai['tanggal']]);
            }

            return $bast;
        });
    }

    /**
     * Menghapus BAST draft penyerahan: baris barangnya dihapus dan barangnya kembali ke gudang.
     *
     * @throws DistribusiException
     */
    public function hapus(Bast $bast): void
    {
        DB::transaction(function () use ($bast): void {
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

            Barang::withTrashed()
                ->whereIn('id', $stays->pluck('barang_id'))
                ->update(['perangkat_daerah_id' => null]);

            $bast->distribusiSerah()->delete();
            $bast->delete();
        });
    }

    /**
     * Mengunci baris BAST dan membaca ulang statusnya, supaya unggah atau tutup yang terjadi
     * bersamaan tidak terlewat.
     *
     * @throws DistribusiException
     */
    private function kunciDraft(Bast $bast): Bast
    {
        $segar = Bast::query()->lockForUpdate()->find($bast->id);

        if (! $segar) {
            throw new DistribusiException('BAST tidak ditemukan.');
        }

        if ($segar->status() === StatusBast::Terunggah) {
            throw new DistribusiException('BAST sudah memiliki berkas bertanda tangan. Hapus berkas itu lebih dulu untuk mengubah atau menghapus BAST.');
        }

        if ($segar->status() === StatusBast::Ditutup) {
            throw new DistribusiException('BAST yang sudah ditutup tidak dapat diubah atau dihapus.');
        }

        return $segar;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
