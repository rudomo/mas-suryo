<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\PerubahanPerangkat;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

/**
 * Perangkat hilang.
 *
 * - Hilang di PD: surat kehilangan (BAST tipe kehilangan, draft; hanya memuat tanggal kehilangan,
 *   tanggal dan tempat tanda tangan, dan data perangkat). Kondisi perangkat jadi Hilang,
 *   tetapi stay-nya TETAP TERBUKA sehingga perangkat tetap tampil di Perangkat Terpasang. Stay baru
 *   ditutup saat surat Selesai (BastFileService, tahap berikutnya); sesudah itu perangkat pindah
 *   ke Log > Barang Hilang dan terkunci.
 * - Hilang di gudang: tanpa dokumen, langsung masuk Log > Barang Hilang.
 * - Ditemukan selagi surat masih draft/terunggah: perangkat dikeluarkan dari surat (baris hilang
 *   dihapus, jejaknya di perubahan_perangkats); perangkat terakhir membawa suratnya.
 * - Ditemukan sesudah surat selesai (atau hilang di gudang): hanya admin, perangkat masuk gudang.
 *
 * Urutan kunci: BAST, lalu stay, lalu baris barang_hilangs, lalu barang.
 */
class HilangService
{
    public const CATATAN_LAPOR = 'Dilaporkan hilang';

    public const CATATAN_LAPOR_GUDANG = 'Dilaporkan hilang di gudang';

    public function __construct(
        private readonly BastFileService $berkas,
        private readonly NomorSuratKehilangan $nomorSurat,
    ) {
    }

    /**
     * Membuat surat kehilangan (draft) untuk satu perangkat daerah.
     *
     * Kunci $data: perangkat_daerah_id, pic_id (Pihak Dua), stay_ids, tanggal (tanggal surat),
     * tempat (tempat ttd), catatan, tanggal_hilang (satu nilai untuk semua perangkat pada surat),
     * kronologi (opsional, disalin ke tiap perangkat), nomor_surat (boleh kosong).
     * Lokasi tiap perangkat disalin dari Lokasi Instalasi stay-nya saat dicatat. Tidak ada Pihak Kesatu.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function laporPd(User $petugas, array $data): Bast
    {
        return DB::transaction(function () use ($petugas, $data): Bast {
            $stayIds = collect($data['stay_ids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->sort()
                ->values();

            if ($stayIds->isEmpty()) {
                throw new DistribusiException('Pilih minimal satu perangkat.');
            }

            $pd = PerangkatDaerah::query()->find($data['perangkat_daerah_id'] ?? null);

            if (! $pd) {
                throw new DistribusiException('Perangkat daerah tidak ditemukan.');
            }

            if (blank($pd->kode_surat)) {
                throw new DistribusiException("Kode surat {$pd->nama} belum diisi. Isi dulu di Data Perangkat Daerah.");
            }

            // find() melewati PIC yang sudah non-aktif (soft delete).
            $pic = Pic::query()->with('user')->find($data['pic_id'] ?? null);

            if (! $pic || (int) $pic->perangkat_daerah_id !== (int) $pd->id) {
                throw new DistribusiException('PIC tidak aktif atau bukan PIC dari perangkat daerah ini.');
            }

            if ($this->bersihkan($data['tempat'] ?? null) === null) {
                throw new DistribusiException('Tempat tanda tangan surat wajib diisi.');
            }

            $tanggal = Carbon::parse($data['tanggal'])->toDateString();
            $kejadian = $this->dataKejadian($data, $tanggal);
            // Nomor asli (boleh kosong) disimpan apa adanya; tanpa nomor dipakai nomor sementara S-xxxxx.
            $nomorKetik = $this->nomorSurat->bersihkan($data['nomor_surat'] ?? null);

            if ($nomorKetik !== null) {
                $this->nomorSurat->pastikanBelumDipakai($nomorKetik);
            }

            $nomor = $nomorKetik ?? $this->nomorSurat->sementara($pd, $tanggal);

            [$stays, $barangs] = $this->kunciPerangkat($stayIds, $pd, $kejadian['tanggal_hilang']);

            $catatan = $this->bersihkan($data['catatan'] ?? null);

            $bast = Bast::query()->create([
                'tipe' => TipeBast::Kehilangan,
                'nomor_bast' => $nomor,
                'nomor_sementara' => $nomorKetik === null,
                'perangkat_daerah_id' => $pd->id,
                'pic_id' => $pic->id,
                'user_id' => $petugas->id,
                'tanggal' => $tanggal,
                'tempat' => $data['tempat'] ?? null,
                'catatan' => $catatan,
                'pihak_dua_nama' => $pic->user->name,
                'pihak_dua_nip' => $pic->nip ?: $pic->user->nip,
                'pihak_dua_jabatan' => $pic->jabatan ?: $pic->user->jabatan,
                'perangkat_daerah_nama' => $pd->nama,
            ]);

            $this->catatHilang($petugas, $bast, $stays, $barangs, $kejadian);

            return $bast;
        });
    }

    /**
     * Menambahkan perangkat ke surat kehilangan yang masih DRAFT (belum ada berkas) milik perangkat
     * daerah yang sama. Perangkat yang ditambahkan memakai tanggal kehilangan, tanggal surat, tempat
     * dan PIC surat itu; hanya kronologi (opsional) yang diisi per laporan. Surat yang sudah
     * terunggah atau selesai tidak pernah diubah diam-diam: buat surat baru.
     *
     * Kunci $data: stay_ids, kronologi (opsional).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function tambahkan(User $petugas, int $suratId, array $data): Bast
    {
        return DB::transaction(function () use ($petugas, $suratId, $data): Bast {
            $stayIds = collect($data['stay_ids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->sort()
                ->values();

            if ($stayIds->isEmpty()) {
                throw new DistribusiException('Pilih minimal satu perangkat.');
            }

            $bast = Bast::query()->lockForUpdate()->find($suratId);

            if (! $bast || $bast->tipe !== TipeBast::Kehilangan) {
                throw new DistribusiException('Surat kehilangan tidak ditemukan.');
            }

            if ($bast->sudahSelesai() || $bast->file_path !== null) {
                throw new DistribusiException('Perangkat hanya dapat ditambahkan ke surat kehilangan yang masih draft (belum ada berkas). Buat surat baru untuk perangkat ini.');
            }

            $pd = PerangkatDaerah::query()->find($bast->perangkat_daerah_id);

            if (! $pd) {
                throw new DistribusiException('Perangkat daerah tidak ditemukan.');
            }

            $tanggalHilang = $bast->hilangs()->min('tanggal_hilang');

            if ($tanggalHilang === null) {
                throw new DistribusiException('Surat kehilangan ini tidak memiliki perangkat.');
            }

            $kejadian = [
                'tanggal_hilang' => Carbon::parse($tanggalHilang)->toDateString(),
                'kronologi' => $this->bersihkan($data['kronologi'] ?? null),
            ];

            [$stays, $barangs] = $this->kunciPerangkat(
                $stayIds,
                $pd,
                $kejadian['tanggal_hilang'],
                'Buat surat kehilangan baru untuk perangkat ini.',
            );

            $this->catatHilang($petugas, $bast, $stays, $barangs, $kejadian);

            return $bast;
        });
    }
    /**
     * PIC untuk surat kehilangan sebuah perangkat terpasang: PIC pada BAST penyerahan bila masih aktif,
     * jika tidak PIC aktif satu-satunya di perangkat daerah itu. Bila PIC asal sudah tidak aktif dan
     * ada beberapa PIC aktif, 'default' kosong dan orangnya harus dipilih.
     *
     * @return array{default: ?Pic, pics: Collection<int, Pic>}
     */
    public function picUntukStay(DistribusiBarang $stay): array
    {
        $stay->loadMissing('bastSerah');

        // Pic::query() melewati PIC yang sudah non-aktif (soft delete).
        $pics = Pic::query()
            ->where('perangkat_daerah_id', $stay->perangkat_daerah_id)
            ->with('user:id,name,nip,jabatan')
            ->get()
            ->sortBy(fn (Pic $p): string => (string) $p->user?->name)
            ->values();

        $default = $pics->firstWhere('id', $stay->bastSerah->pic_id)
            ?? ($pics->count() === 1 ? $pics->first() : null);

        return ['default' => $default, 'pics' => $pics];
    }

    /**
     * Melaporkan SATU perangkat terpasang hilang (satu surat untuk satu perangkat). Hanya tanggal
     * kehilangan dan kronologi (opsional) yang diketik; sisanya diturunkan dari BAST penyerahan:
     * perangkat daerah dari stay, tempat ttd dari BAST penyerahan, PIC dari BAST penyerahan (atau PIC
     * satu-satunya; bila perlu dipilih lewat pic_id), tanggal surat = hari ini.
     *
     * Kunci $data: tanggal_hilang, kronologi (opsional), pic_id (opsional).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function laporPerangkat(User $petugas, int $stayId, array $data): Bast
    {
        $stay = DistribusiBarang::query()->with('bastSerah')->find($stayId);

        if (! $stay) {
            throw new DistribusiException('Perangkat tidak ditemukan.');
        }

        $picId = $data['pic_id'] ?? null;

        if (blank($picId)) {
            $picId = $this->picUntukStay($stay)['default']?->id;
        }

        if ($picId === null) {
            throw new DistribusiException('Pilih PIC yang menandatangani surat.');
        }

        return $this->laporPd($petugas, [
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'pic_id' => $picId,
            'stay_ids' => [$stay->id],
            'tanggal' => Carbon::today()->toDateString(),
            'tempat' => $stay->bastSerah->tempat,
            'catatan' => null,
            'tanggal_hilang' => $data['tanggal_hilang'] ?? null,
            'kronologi' => $data['kronologi'] ?? null,
            'nomor_surat' => null,
        ]);
    }
    /**
     * Mengunci dan memeriksa perangkat yang akan dilaporkan hilang: stay terbuka di perangkat daerah
     * ini, BAST penyerahannya sudah selesai, belum Hilang, dan tanggal kejadian tidak sebelum tanggal
     * serah. Urutan kunci: BAST penyerahan, lalu stay, lalu barang.
     *
     * @param  Collection<int, int>  $stayIds
     * @return array{0: Collection<int, DistribusiBarang>, 1: Collection<int, Barang>}
     *
     * @throws DistribusiException
     */
    private function kunciPerangkat(Collection $stayIds, PerangkatDaerah $pd, string $tanggalHilang, string $saran = ''): array
    {
        $bastIds = DistribusiBarang::query()
            ->whereIn('id', $stayIds)
            ->pluck('bast_serah_id')
            ->unique()
            ->sort()
            ->values();

        $basts = Bast::query()->whereIn('id', $bastIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $stays = DistribusiBarang::query()->whereIn('id', $stayIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        if ($stays->count() !== $stayIds->count()) {
            throw new DistribusiException('Ada perangkat yang tidak ditemukan.');
        }

        $barangs = Barang::withTrashed()
            ->whereIn('id', $stays->pluck('barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $kondisiHilang = $this->kondisiHilang();
        $sudahHilang = BarangHilang::query()
            ->whereIn('barang_id', $barangs->keys())
            ->where('aktif', 1)
            ->pluck('barang_id')
            ->all();

        $masalah = [];

        foreach ($stays as $stay) {
            $barang = $barangs[$stay->barang_id] ?? null;
            $nama = $this->namaBarang($barang, (int) $stay->barang_id);
            $bastSerah = $basts[$stay->bast_serah_id];

            if (! $barang) {
                $masalah[] = "{$nama} tidak ditemukan.";
            } elseif (! $stay->isAktif()) {
                $masalah[] = "{$nama} tidak lagi terpasang.";
            } elseif ((int) $stay->perangkat_daerah_id !== (int) $pd->id) {
                $masalah[] = "{$nama} tidak terpasang di {$pd->nama}.";
            } elseif (! $bastSerah->sudahSelesai()) {
                $masalah[] = "{$nama}: BAST penyerahan {$bastSerah->nomor_bast} belum selesai.";
            } elseif ($stay->bast_tarik_id !== null) {
                $masalah[] = "{$nama} ada di BAST penarikan yang belum selesai. Keluarkan dulu dari BAST penarikan.";
            } elseif ((int) $barang->kondisi_id === (int) $kondisiHilang->id || in_array($barang->id, $sudahHilang, true)) {
                $masalah[] = "{$nama} sudah dilaporkan hilang.";
            } elseif ($tanggalHilang < $stay->tanggal_serah->toDateString()) {
                $masalah[] = trim("{$nama}: tanggal kejadian tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}). {$saran}");
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        return [$stays, $barangs];
    }

    /**
     * Mencatat hilang: kondisi perangkat jadi Hilang (stay tetap terbuka), satu baris riwayat dan satu
     * baris barang_hilangs per perangkat. Lokasi disalin dari Lokasi Instalasi stay.
     *
     * @param  Collection<int, DistribusiBarang>  $stays
     * @param  Collection<int, Barang>  $barangs
     * @param  array{tanggal_hilang: string, kronologi: ?string}  $kejadian
     */
    private function catatHilang(User $petugas, Bast $bast, Collection $stays, Collection $barangs, array $kejadian): void
    {
        $kondisiHilang = $this->kondisiHilang();

        foreach ($stays as $stay) {
            $barang = $barangs[$stay->barang_id];
            $kondisiLama = (int) $barang->kondisi_id;

            $barang->update(['kondisi_id' => $kondisiHilang->id]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $petugas->id,
                'kondisi_sebelum_id' => $kondisiLama,
                'kondisi_sesudah_id' => $kondisiHilang->id,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => $stay->id,
                'catatan' => self::CATATAN_LAPOR,
            ]);

            BarangHilang::create([
                'barang_id' => $barang->id,
                'bast_id' => $bast->id,
                'distribusi_barang_id' => $stay->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'kondisi_sebelum_id' => $kondisiLama,
                'tanggal_hilang' => $kejadian['tanggal_hilang'],
                'lokasi' => $this->salinLokasi($stay->lokasi_penempatan),
                'kronologi' => $kejadian['kronologi'],
                'dicatat_by' => $petugas->id,
                'aktif' => 1,
            ]);
        }
    }

    /**
     * Mencatat perangkat yang hilang di gudang (tanpa surat). Langsung masuk Log > Barang Hilang.
     *
     * Kunci $data: barang_id, tanggal_hilang, kronologi (opsional). Lokasi disalin dari lokasi
     * perangkat saat dicatat (tidak diketik).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function laporGudang(User $petugas, array $data): BarangHilang
    {
        return DB::transaction(function () use ($petugas, $data): BarangHilang {
            $kejadian = $this->dataKejadian($data, null);

            $barang = Barang::query()->lockForUpdate()->find($data['barang_id'] ?? null);

            if (! $barang) {
                throw new DistribusiException('Perangkat tidak ditemukan.');
            }

            $nama = $this->namaBarang($barang, (int) $barang->id);
            $kondisiHilang = $this->kondisiHilang();

            if ($barang->perangkat_daerah_id !== null || DistribusiBarang::query()->where('barang_id', $barang->id)->where('aktif', 1)->exists()) {
                throw new DistribusiException("{$nama} sedang terpasang. Laporkan lewat menu Hilang di Perangkat Terpasang.");
            }

            if ((int) $barang->kondisi_id === (int) $kondisiHilang->id
                || BarangHilang::query()->where('barang_id', $barang->id)->where('aktif', 1)->exists()) {
                throw new DistribusiException("{$nama} sudah dilaporkan hilang.");
            }

            $kondisiLama = (int) $barang->kondisi_id;

            $barang->update(['kondisi_id' => $kondisiHilang->id]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => null,
                'user_id' => $petugas->id,
                'kondisi_sebelum_id' => $kondisiLama,
                'kondisi_sesudah_id' => $kondisiHilang->id,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => null,
                'catatan' => self::CATATAN_LAPOR_GUDANG,
            ]);

            return BarangHilang::create([
                'barang_id' => $barang->id,
                'bast_id' => null,
                'distribusi_barang_id' => null,
                'perangkat_daerah_id' => null,
                'kondisi_sebelum_id' => $kondisiLama,
                'tanggal_hilang' => $kejadian['tanggal_hilang'],
                'lokasi' => $this->salinLokasi($barang->lokasi),
                'kronologi' => $kejadian['kronologi'],
                'dicatat_by' => $petugas->id,
                'aktif' => 1,
            ]);
        });
    }

    /**
     * Ditemukan selagi surat kehilangannya masih draft atau terunggah (teknisi dan admin). Perangkat
     * dikeluarkan dari surat dan tetap terpasang di PD dengan kondisi yang dipilih; baris hilangnya
     * dihapus (jejak di perubahan_perangkats). Berkas yang sudah diunggah ikut dihapus. Perangkat
     * terakhir membawa suratnya.
     *
     * @throws DistribusiException
     */
    public function temukanDraft(BarangHilang $hilang, User $oleh, int $kondisiId, string $catatan): void
    {
        DB::transaction(function () use ($hilang, $oleh, $kondisiId, $catatan): void {
            if ($hilang->bast_id === null) {
                throw new DistribusiException('Perangkat ini hilang di gudang. Tandai ditemukan dari halaman Log Barang Hilang.');
            }

            $bast = Bast::query()->lockForUpdate()->find($hilang->bast_id);

            if (! $bast || $bast->tipe !== TipeBast::Kehilangan) {
                throw new DistribusiException('Surat kehilangan tidak ditemukan.');
            }

            if ($bast->sudahSelesai()) {
                throw new DistribusiException('Surat kehilangan sudah selesai. Penandaan ditemukan sesudah selesai hanya dapat dilakukan admin dari halaman Log Barang Hilang.');
            }

            $stay = DistribusiBarang::query()->lockForUpdate()->find($hilang->distribusi_barang_id);
            $hilang = BarangHilang::query()->lockForUpdate()->find($hilang->id);

            if (! $stay || ! $hilang || (int) $hilang->aktif !== 1 || (int) $hilang->bast_id !== (int) $bast->id) {
                throw new DistribusiException('Perangkat ini sudah tidak berstatus hilang pada surat ini.');
            }

            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($hilang->barang_id);
            $kondisiHilang = $this->kondisiHilang();
            $baru = Kondisi::query()->find($kondisiId);
            $catatan = $this->bersihkan($catatan);

            if (! $baru || $baru->kondisi === Kondisi::HILANG) {
                throw new DistribusiException('Kondisi tidak valid.');
            }

            if ($catatan === null) {
                throw new DistribusiException('Catatan wajib diisi.');
            }

            if ((int) $barang->kondisi_id !== (int) $kondisiHilang->id) {
                throw new DistribusiException('Kondisi perangkat sudah berubah sejak dilaporkan hilang.');
            }

            $terakhir = BarangHilang::query()->where('bast_id', $bast->id)->count() === 1;

            PerubahanPerangkat::create([
                'jenis' => PerubahanPerangkat::TEMUKAN_DRAFT,
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $hilang->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'bast_id' => $bast->id,
                'nomor_bast' => $bast->nomor_bast,
                'distribusi_barang_id' => $stay->id,
                'sebelum' => [
                    'tanggal_hilang' => $hilang->tanggal_hilang?->toDateString(),
                    'lokasi' => $hilang->lokasi,
                    'kronologi' => $hilang->kronologi,
                    'kondisi_sebelum_hilang' => Kondisi::query()->whereKey($hilang->kondisi_sebelum_id)->value('kondisi'),
                ],
                'sesudah' => ['kondisi' => $baru->kondisi, 'surat_dihapus' => $terakhir],
                'catatan' => $catatan,
            ]);

            $barang->update(['kondisi_id' => $baru->id]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'kondisi_sebelum_id' => $kondisiHilang->id,
                'kondisi_sesudah_id' => $baru->id,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => $stay->id,
                'catatan' => $catatan,
            ]);

            $hilang->delete();

            if ($terakhir) {
                $this->berkas->hapusDiskSetelahCommit($bast->file_path);
                $bast->delete();

                return;
            }

            // Daftar perangkat pada surat berubah, jadi berkas yang sudah diunggah tidak lagi cocok.
            $this->berkas->hapusBerkasDraft($bast);
        });
    }

    /**
     * Ditemukan sesudah surat selesai, atau hilang di gudang (admin). Perangkat masuk gudang dengan
     * kondisi yang dipilih; baris hilangnya tetap ada sebagai riwayat (Ditemukan).
     *
     * Kunci $data: tanggal (tanggal ditemukan), kondisi_id, catatan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function temukanSetelahSelesai(BarangHilang $hilang, User $oleh, array $data): void
    {
        DB::transaction(function () use ($hilang, $oleh, $data): void {
            if ($hilang->bast_id !== null) {
                $bast = Bast::query()->lockForUpdate()->find($hilang->bast_id);

                if (! $bast || $bast->tipe !== TipeBast::Kehilangan) {
                    throw new DistribusiException('Surat kehilangan tidak ditemukan.');
                }

                if (! $bast->sudahSelesai()) {
                    throw new DistribusiException('Surat kehilangan belum selesai. Tandai ditemukan dari Perangkat Terpasang.');
                }
            }

            $hilang = BarangHilang::query()->lockForUpdate()->find($hilang->id);

            if (! $hilang || (int) $hilang->aktif !== 1) {
                throw new DistribusiException('Perangkat ini sudah tidak berstatus hilang.');
            }

            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($hilang->barang_id);
            $kondisiHilang = $this->kondisiHilang();
            $baru = Kondisi::query()->find($data['kondisi_id'] ?? null);
            $catatan = $this->bersihkan($data['catatan'] ?? null);

            if (! $baru || $baru->kondisi === Kondisi::HILANG) {
                throw new DistribusiException('Kondisi tidak valid.');
            }

            if ($catatan === null) {
                throw new DistribusiException('Catatan wajib diisi.');
            }

            if ((int) $barang->kondisi_id !== (int) $kondisiHilang->id) {
                throw new DistribusiException('Kondisi perangkat sudah berubah sejak dilaporkan hilang.');
            }

            $mentah = trim((string) ($data['tanggal'] ?? ''));

            if ($mentah === '') {
                throw new DistribusiException('Tanggal ditemukan wajib diisi.');
            }

            $tanggal = Carbon::parse($mentah)->toDateString();

            if ($tanggal < $hilang->tanggal_hilang->toDateString()) {
                throw new DistribusiException('Tanggal ditemukan tidak boleh sebelum tanggal kejadian ('.$hilang->tanggal_hilang->format('d-m-Y').').');
            }

            if ($tanggal > Carbon::today()->toDateString()) {
                throw new DistribusiException('Tanggal ditemukan tidak boleh di masa depan.');
            }

            // Stay-nya sudah ditutup saat surat selesai, jadi perangkat memang berada di gudang.
            $barang->update(['kondisi_id' => $baru->id]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => null,
                'user_id' => $oleh->id,
                'kondisi_sebelum_id' => $kondisiHilang->id,
                'kondisi_sesudah_id' => $baru->id,
                'tanggal_perubahan' => now(),
                'distribusi_barang_id' => $hilang->distribusi_barang_id,
                'catatan' => $catatan,
            ]);

            $hilang->update([
                'ditemukan_at' => $tanggal,
                'ditemukan_by' => $oleh->id,
                'kondisi_ditemukan_id' => $baru->id,
                'catatan_ditemukan' => $catatan,
                'aktif' => null,
            ]);
        });
    }

    /**
     * Data kejadian: tanggal kehilangan (satu nilai untuk semua perangkat pada satu laporan) dan
     * kronologi opsional. Tempat kejadian tidak diketik; lokasi disalin dari perangkat.
     *
     * @param  array<string, mixed>  $data
     * @return array{tanggal_hilang: string, kronologi: ?string}
     *
     * @throws DistribusiException
     */
    private function dataKejadian(array $data, ?string $tanggalSurat): array
    {
        $mentah = trim((string) ($data['tanggal_hilang'] ?? ''));

        if ($mentah === '') {
            throw new DistribusiException('Tanggal kejadian wajib diisi.');
        }

        $tanggal = Carbon::parse($mentah)->toDateString();

        if ($tanggal > Carbon::today()->toDateString()) {
            throw new DistribusiException('Tanggal kejadian tidak boleh di masa depan.');
        }

        if ($tanggalSurat !== null && $tanggal > $tanggalSurat) {
            throw new DistribusiException('Tanggal kejadian tidak boleh setelah tanggal surat.');
        }

        return [
            'tanggal_hilang' => $tanggal,
            'kronologi' => $this->bersihkan($data['kronologi'] ?? null),
        ];
    }

    // /** @throws DistribusiException */
    // private function nomorUrut(mixed $nilai): ?int
    // {
    //     $teks = trim((string) $nilai);

    //     if ($teks === '') {
    //         return null;
    //     }

    //     if (! ctype_digit($teks)) {
    //         throw new DistribusiException('Nomor urut surat harus berupa angka.');
    //     }

    //     return (int) $teks;
    // }

    /** Salinan lokasi perangkat saat dicatat hilang (muat di kolom 200 karakter, kosong = null). */
    private function salinLokasi(mixed $lokasi): ?string
    {
        $teks = $this->bersihkan($lokasi);

        return $teks === null ? null : Str::limit($teks, 200, '');
    }

    private function kondisiHilang(): Kondisi
    {
        return Kondisi::query()->where('kondisi', Kondisi::HILANG)->firstOrFail();
    }

    private function namaBarang(?Barang $barang, int $barangId): string
    {
        return $barang
            ? $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')'
            : 'Perangkat ID '.$barangId;
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
