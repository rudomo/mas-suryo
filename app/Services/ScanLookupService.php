<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangHabisPakai;
use App\Models\Kondisi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cek satu kode atau serial number: di mana barang itu sekarang dan catatan terakhirnya. Hanya baca.
 * Tautan hanya disertakan bila petugas boleh membuka halaman tujuannya.
 */
class ScanLookupService
{
    /**
     * @return array{status: string, kode: string, item: ?array<string, ?string>, rows: list<array{label: string, value: string}>, links: list<array{label: string, url: string}>}
     */
    public function cari(User $user, string $kode): array
    {
        // Kode dulu (unik di kedua tabel), baru serial number.
        $barang = $user->can('barang.view') ? $this->cocok(Barang::withTrashed(), 'kode', $kode) : null;

        if (! $barang && $user->can('habis_pakai.view')) {
            $habisPakai = $this->cocok(BarangHabisPakai::withTrashed(), 'kode', $kode);

            if ($habisPakai) {
                return $this->habisPakai($user, $kode, $habisPakai);
            }
        }

        if (! $barang && $user->can('barang.view')) {
            $barang = $this->cocok(Barang::withTrashed(), 'serial', $kode);
        }

        return $barang
            ? $this->perangkat($user, $kode, $barang)
            : $this->hasil('tidak_ditemukan', $kode);
    }

    private function cocok(Builder $query, string $kolom, string $nilai): mixed
    {
        return $query->whereRaw("LOWER({$kolom}) = ?", [mb_strtolower($nilai)])->first();
    }

    private function perangkat(User $user, string $kode, Barang $barang): array
    {
        $barang->load(['kategoriBarang:id,nama', 'kondisi:id,kondisi']);

        $item = [
            'nama' => $barang->nama,
            'kode' => $barang->kode,
            'serial' => $barang->serial,
            'kategori' => $barang->kategoriBarang?->nama,
            'kondisi' => $barang->kondisi?->kondisi,
        ];
        $logKondisi = $this->tautan($user, 'riwayat_kondisi.view', 'Log Kondisi', 'log.kondisi_perangkat.index', ['q' => $barang->kode]);

        if ($barang->trashed()) {
            return $this->hasil('dihapus', $kode, $item, ['Dihapus pada' => $this->tanggal($barang->deleted_at)], [$logKondisi]);
        }

        if ($hilang = $barang->hilangAktif()->with(['perangkatDaerah', 'bast'])->first()) {
            $bast = $hilang->bast;
            $rows = [
                'Hilang di' => $hilang->perangkatDaerah?->nama ?? 'Gudang',
                'Tanggal hilang' => $this->tanggal($hilang->tanggal_hilang),
                'Lokasi' => $hilang->lokasi,
                'Surat' => $bast ? ($bast->nomorTampil() ?? 'Belum bernomor').' ('.$bast->statusDasar()->label().')' : null,
                'Kronologi' => $hilang->kronologi,
            ];
            // Selama suratnya belum selesai, perangkatnya masih di Perangkat Terpasang.
            $link = $bast && ! $bast->sudahSelesai()
                ? $this->tautan($user, 'distribusi.view', 'Perangkat Terpasang', 'distribusi.terpasang.index', ['stay' => $hilang->distribusi_barang_id])
                : $this->tautan($user, 'hilang.view', 'Log Barang Hilang', 'log.perangkat_hilang.index', ['q' => $barang->kode]);

            return $this->hasil('hilang', $kode, $item, $rows, [$link]);
        }

        if ($stay = $barang->distribusiAktif()->with(['perangkatDaerah' => fn ($q) => $q->withTrashed(), 'bastSerah', 'bastTarik'])->first()) {
            $bast = $stay->bastSerah;
            $rows = [
                'Perangkat daerah' => $stay->perangkatDaerah?->nama,
                'Lokasi instalasi' => $stay->lokasi_penempatan,
                'Sejak' => $this->tanggal($stay->tanggal_serah),
                'BAST' => $bast->nomor_bast.' ('.$bast->statusDasar()->label().')',
                'Penarikan diproses' => $stay->bastTarik?->nomor_bast,
                'Catatan' => $stay->catatan,
            ];

            return $this->hasil('terpasang', $kode, $item, $rows, [
                $this->tautan($user, 'distribusi.view', 'Perangkat Terpasang', 'distribusi.terpasang.index', ['stay' => $stay->id]),
                $this->tautan($user, 'bast.view', 'Buka BAST', 'distribusi.bast.show', ['bast' => $bast->id]),
            ]);
        }

        if ($barang->kondisi?->kondisi === Kondisi::RUSAK_TOTAL) {
            $riwayat = $barang->riwayatKondisis()->with('user:id,name')->latest('id')->first();
            $rows = [
                'Sejak' => $this->tanggal($riwayat?->tanggal_perubahan),
                'Oleh' => $riwayat?->user?->name,
                'Catatan' => $riwayat?->catatan,
            ];

            return $this->hasil('rusak_total', $kode, $item, $rows, [$logKondisi]);
        }

        $terakhir = $barang->distribusiBarangs()
            ->with(['perangkatDaerah' => fn ($q) => $q->withTrashed()])
            ->whereNull('aktif')
            ->latest('tanggal_kembali')
            ->latest('id')
            ->first();
        $rows = [
            'Lokasi simpan' => $barang->lokasi,
            'Riwayat' => $terakhir
                ? "Terakhir di {$terakhir->perangkatDaerah?->nama}, kembali {$this->tanggal($terakhir->tanggal_kembali)}"
                : 'Belum pernah dipasang',
        ];

        return $this->hasil('gudang', $kode, $item, $rows, [
            $this->tautan($user, 'barang.view', 'Buka di Gudang', 'gudang.perangkat.index', ['q' => $barang->kode]),
        ]);
    }

    private function habisPakai(User $user, string $kode, BarangHabisPakai $barang): array
    {
        $item = [
            'nama' => $barang->nama,
            'kode' => $barang->kode,
            'serial' => null,
            'kategori' => $barang->kategoriBarang?->nama,
            'kondisi' => null,
        ];

        if ($barang->trashed()) {
            return $this->hasil('dihapus', $kode, $item, ['Dihapus pada' => $this->tanggal($barang->deleted_at)]);
        }

        $angka = fn (mixed $nilai): string => (float) $nilai.' '.$barang->satuan;
        $rows = [
            'Stok' => $angka($barang->jumlah)." ({$barang->status})",
            'Stok minimal' => $angka($barang->minimal),
            'Lokasi simpan' => $barang->lokasi_simpan,
        ];

        return $this->hasil('habis_pakai', $kode, $item, $rows, [
            $this->tautan($user, 'habis_pakai.view', 'Buka di Gudang', 'gudang.habis_pakai.index', ['q' => $barang->kode]),
        ]);
    }

    /**
     * @param  array<string, ?string>|null  $item
     * @param  array<string, ?string>  $rows
     * @param  list<?array{label: string, url: string}>  $links
     */
    private function hasil(string $status, string $kode, ?array $item = null, array $rows = [], array $links = []): array
    {
        return [
            'status' => $status,
            'kode' => $kode,
            'item' => $item,
            'rows' => collect($rows)->filter()->map(fn (string $value, string $label) => compact('label', 'value'))->values()->all(),
            'links' => array_values(array_filter($links)),
        ];
    }

    /** @return ?array{label: string, url: string} */
    private function tautan(User $user, string $izin, string $label, string $route, array $parameter): ?array
    {
        return $user->can($izin) ? ['label' => $label, 'url' => route($route, $parameter)] : null;
    }

    private function tanggal(?CarbonInterface $tanggal): ?string
    {
        return $tanggal?->locale('id')->translatedFormat('j M Y');
    }
}
