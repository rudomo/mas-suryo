<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\HilangRequest;
use App\Http\Requests\Distribusi\TemukanHilangRequest;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\HilangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Perangkat hilang di perangkat daerah (dari Perangkat Terpasang). Satu surat kehilangan untuk satu
 * perangkat dibuat di sini; siklus hidup suratnya (ubah, hapus, unggah, selesai) lewat controller BAST.
 */
class HilangController extends Controller
{
    /**
     * Data untuk dialog Hilang: perangkat, perangkat daerah, tempat ttd dan PIC yang akan dipakai
     * surat (semuanya dari BAST penyerahan, hanya ditampilkan). 'pics' berisi pilihan hanya bila PIC
     * asal sudah tidak aktif dan ada beberapa PIC aktif; selain itu kosong.
     */
    public function data(DistribusiBarang $stay, HilangService $hilang): JsonResponse
    {
        $stay->loadMissing(['bastSerah', 'barang' => fn ($q) => $q->withTrashed(), 'barang.kategoriBarang']);

        if (! $stay->isAktif()) {
            return response()->json(['message' => 'Perangkat ini tidak lagi terpasang.'], 422);
        }

        if (! $stay->bastSerah->sudahSelesai()) {
            return response()->json([
                'message' => 'Perangkat ini belum dapat dilaporkan hilang karena BAST penyerahannya belum selesai.',
            ], 422);
        }

        if ($stay->barang->hilangAktif()->exists()) {
            return response()->json(['message' => 'Perangkat ini sudah dilaporkan hilang.'], 422);
        }

        $pd = PerangkatDaerah::query()->withTrashed()->find($stay->perangkat_daerah_id);

        if (blank($pd?->kode_surat)) {
            return response()->json([
                'message' => 'Kode surat '.($pd?->nama ?? 'perangkat daerah ini').' belum diisi. Isi dulu di Data Perangkat Daerah.',
            ], 422);
        }

        ['default' => $pic, 'pics' => $pics] = $hilang->picUntukStay($stay);

        if ($pics->isEmpty()) {
            return response()->json([
                'message' => $pd->nama.' belum memiliki PIC aktif, sehingga surat kehilangan belum dapat dibuat.',
            ], 422);
        }

        $tampil = fn (Pic $p): array => [
            'id' => $p->id,
            'nama' => $p->user->name,
            'nip' => $p->nip ?: $p->user->nip,
            'jabatan' => $p->jabatan ?: $p->user->jabatan,
        ];

        return response()->json([
            'stay_id' => $stay->id,
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'perangkat_daerah_nama' => $pd->nama,
            'kode_perangkat_daerah' => $pd->kode_perangkat_daerah,
            'kode_surat' => $pd->kode_surat,
            'tempat' => $stay->bastSerah->tempat,
            'perangkat' => [
                'nama' => $stay->barang->nama,
                'kategori_nama' => $stay->barang->kategoriBarang?->nama,
                'kode' => $stay->barang->kode,
                'serial' => $stay->barang->serial,
                'lokasi_penempatan' => $stay->lokasi_penempatan,
                'tanggal_serah' => $stay->tanggal_serah?->toDateString(),
            ],
            'pic' => $pic ? $tampil($pic) : null,
            'pics' => $pic ? [] : $pics->map($tampil)->values(),
        ]);
    }

    /** Membuat surat kehilangan (draft) untuk satu perangkat terpasang. */
    public function store(HilangRequest $request, HilangService $hilang): RedirectResponse
    {
        try {
            $bast = $hilang->laporPerangkat(
                $request->user(),
                $request->integer('stay_id'),
                $request->dataForService(),
            );
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['hilang' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kehilangan dicatat sebagai draft surat kehilangan'
                .($bast->nomor_sementara ? ' (belum bernomor).' : ' '.$bast->nomor_bast.'.'),
        ]);

        return back();
    }

    /**
     * Ditemukan selagi surat kehilangannya masih draft/terunggah: perangkat dikeluarkan dari surat dan
     * tetap terpasang di perangkat daerah. Perangkat terakhir membawa suratnya.
     */
    public function ditemukan(TemukanHilangRequest $request, BarangHilang $hilang, HilangService $service): RedirectResponse
    {
        $bastId = $hilang->bast_id;

        try {
            $service->temukanDraft(
                $hilang,
                $request->user(),
                $request->integer('kondisi_id'),
                (string) $request->input('catatan'),
            );
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['ditemukan' => $e->getMessage()]);
        }

        $suratAda = $bastId !== null && Bast::query()->whereKey($bastId)->exists();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $suratAda
                ? 'Perangkat ditandai ditemukan dan dikeluarkan dari surat kehilangan.'
                : 'Perangkat ditandai ditemukan. Itu perangkat terakhir, jadi draft surat kehilangannya ikut dihapus.',
        ]);

        return back();
    }
}
