<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\BastPerangkatHapusRequest;
use App\Http\Requests\Distribusi\BastPerangkatRequest;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Services\Distribusi\BastPerangkatService;
use App\Services\Distribusi\DistribusiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Perangkat pada satu BAST dari halaman detailnya: pilihan untuk dialog, tambah, dan keluarkan. */
class BastPerangkatController extends Controller
{
    /** Options for the "Tambah Perangkat" dialog (JSON, loaded when it opens). */
    public function data(Bast $bast, BastPerangkatService $service): JsonResponse
    {
        try {
            return response()->json($service->pilihan($bast));
        } catch (DistribusiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function store(BastPerangkatRequest $request, Bast $bast, BastPerangkatService $service): RedirectResponse
    {
        $adaBerkas = $bast->file_path !== null;

        try {
            $service->tambah($request->user(), $bast, $request->dataForService());
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['tambah_perangkat' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => $adaBerkas ? 'info' : 'success',
            'message' => 'Perangkat ditambahkan ke '.$bast->sebutan().'.'
                .($adaBerkas ? ' Dokumen yang sudah diunggah dihapus karena daftar perangkatnya berubah; unggah ulang dokumen yang sesuai.' : ''),
        ]);

        return back();
    }

    /**
     * Removes one device from a draft or terunggah penyerahan/penarikan BAST. The last device takes
     * the BAST with it, so then go to the list.
     */
    public function destroy(BastPerangkatHapusRequest $request, Bast $bast, DistribusiBarang $stay, BastPerangkatService $service): RedirectResponse
    {
        $adaBerkas = $bast->file_path !== null;

        try {
            $service->hapus($request->user(), $bast, $stay, (string) $request->input('catatan'));
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['hapus_perangkat' => $e->getMessage()]);
        }

        $bastAda = Bast::query()->whereKey($bast->id)->exists();

        Inertia::flash('toast', [
            'type' => $bastAda && $adaBerkas ? 'info' : 'success',
            'message' => $bastAda
                ? 'Perangkat dikeluarkan dari '.$bast->sebutan().'.'
                    .($adaBerkas ? ' Dokumen yang sudah diunggah dihapus karena daftar perangkatnya berubah; unggah ulang dokumen yang sesuai.' : '')
                : 'Perangkat dihapus. Itu perangkat terakhir, jadi '.$bast->sebutan().' ikut dihapus.',
        ]);

        return $bastAda ? back() : to_route('distribusi.bast.index');
    }
}
