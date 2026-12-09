<?php

namespace App\Http\Controllers\Distribusi;

use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\HilangRequest;
use App\Http\Requests\Distribusi\TemukanHilangRequest;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\HilangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Perangkat hilang di perangkat daerah (dari Perangkat Terpasang). Surat kehilangan dibuat di sini;
 * siklus hidup suratnya (ubah, hapus, unggah, selesai) lewat controller BAST.
 */
class HilangController extends Controller
{
    /**
     * Data untuk dialog Hilang: perangkat daerah, PIC, perangkat yang bisa dilaporkan hilang,
     * dan surat kehilangan draft milik perangkat daerah itu (untuk "Tambahkan ke surat").
     */
    public function data(DistribusiBarang $stay): JsonResponse
    {
        $stay->loadMissing(['bastSerah', 'barang' => fn ($q) => $q->withTrashed()]);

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

        // Active PICs of this perangkat daerah (soft-deleted ones are not found).
        $pics = Pic::query()
            ->where('perangkat_daerah_id', $stay->perangkat_daerah_id)
            ->with('user:id,name,nip,jabatan')
            ->get(['id', 'perangkat_daerah_id', 'user_id', 'nip', 'jabatan'])
            ->sortBy(fn (Pic $p) => $p->user->name)
            ->values();

        // Default: the PIC on the original penyerahan BAST if still active, else the only PIC there is.
        $picAsal = $stay->bastSerah->pic_id;
        $picDefault = $pics->contains('id', $picAsal)
            ? $picAsal
            : ($pics->count() === 1 ? $pics->first()->id : null);

        $hilangId = Kondisi::query()->where('kondisi', Kondisi::HILANG)->value('id');

        // Devices of this perangkat daerah that can still be reported (finished penyerahan, not Hilang).
        $perangkat = DistribusiBarang::query()
            ->aktif()
            ->where('perangkat_daerah_id', $stay->perangkat_daerah_id)
            ->whereHas('bastSerah', fn ($q) => $q->whereNotNull('closed_at'))
            ->whereHas('barang', fn ($q) => $q->where('kondisi_id', '!=', $hilangId))
            ->whereDoesntHave('barang.hilangAktif')
            ->with(['barang' => fn ($q) => $q->withTrashed()])
            ->get()
            ->sortBy(fn (DistribusiBarang $s) => $s->barang->nama)
            ->values();

        // Draft letters (no file yet) of this perangkat daerah; devices can be added to them.
        $surat = Bast::query()
            ->where('tipe', TipeBast::Kehilangan)
            ->where('perangkat_daerah_id', $stay->perangkat_daerah_id)
            ->whereNull('closed_at')
            ->whereNull('file_path')
            ->withCount('hilangs')
            ->withMin('hilangs', 'tanggal_hilang')
            ->orderBy('id')
            ->get();

        return response()->json([
            'stay_id' => $stay->id,
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'perangkat_daerah_nama' => $pd?->nama ?? '-',
            'kode_surat' => $pd?->kode_surat,
            'pic_id' => $picDefault,
            'pics' => $pics->map(fn (Pic $p) => [
                'id' => $p->id,
                'nama' => $p->user->name,
                'nip' => $p->nip ?: $p->user->nip,
                'jabatan' => $p->jabatan ?: $p->user->jabatan,
            ])->values(),
            'perangkat' => $perangkat->map(fn (DistribusiBarang $s) => [
                'stay_id' => $s->id,
                'nama' => $s->barang->nama,
                'kode' => $s->barang->kode,
                'serial' => $s->barang->serial,
                'lokasi_penempatan' => $s->lokasi_penempatan,
                'tanggal_serah' => $s->tanggal_serah?->toDateString(),
            ])->values(),
            'surat' => $surat->map(fn (Bast $b) => [
                'id' => $b->id,
                // null while the number is not filled in yet ("Belum bernomor").
                'nomor_bast' => $b->nomor_sementara ? null : $b->nomor_bast,
                'tanggal' => $b->tanggal?->toDateString(),
                'tanggal_hilang' => $b->hilangs_min_tanggal_hilang,
                'jumlah_perangkat' => (int) $b->hilangs_count,
            ])->values(),
        ]);
    }

    /** Membuat surat kehilangan baru, atau menambahkan perangkat ke surat draft (surat_id terisi). */
    public function store(HilangRequest $request, HilangService $hilang): RedirectResponse
    {
        try {
            if ($request->filled('surat_id')) {
                $bast = $hilang->tambahkan($request->user(), $request->integer('surat_id'), $request->dataForService());
                $pesan = 'Perangkat ditambahkan ke surat kehilangan '.($bast->nomor_sementara ? '(belum bernomor)' : $bast->nomor_bast).'.';
            } else {
                $bast = $hilang->laporPd($request->user(), $request->dataForService());
                $pesan = 'Kehilangan dicatat sebagai draft surat kehilangan'
                    .($bast->nomor_sementara ? ' (belum bernomor).' : ' '.$bast->nomor_bast.'.');
            }
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['hilang' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $pesan]);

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
