<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\TarikRequest;
use App\Http\Requests\Distribusi\TerpasangHapusRequest;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Services\Distribusi\BastDraftService;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\PenarikanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PenarikanController extends Controller
{
    public function store(TarikRequest $request, PenarikanService $penarikan): RedirectResponse
    {
        try {
            $bast = $penarikan->buat($request->user(), $request->dataForService());
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['tarik' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Penarikan disimpan sebagai draft BAST '.$bast->nomor_bast.'.',
        ]);

        return back();
    }

    /**
     * Removes one device from a draft or terunggah penarikan BAST (the device goes back to its
     * perangkat daerah). The last device takes the BAST with it.
     */
    public function hapusItem(TerpasangHapusRequest $request, DistribusiBarang $stay, BastDraftService $draft): RedirectResponse
    {
        $bastId = $stay->bast_kembali_id;

        try {
            $draft->hapusItemKembali($stay, $request->user(), (string) $request->input('catatan'));
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['penarikan' => $e->getMessage()]);
        }

        $bastAda = $bastId !== null && Bast::query()->whereKey($bastId)->exists();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bastAda
                ? 'Perangkat dihapus dari BAST penarikan dan kembali terpasang di perangkat daerah.'
                : 'Perangkat dihapus. Itu perangkat terakhir, jadi draft BAST penarikannya ikut dihapus.',
        ]);

        // With its last device gone the BAST no longer exists, so go to the list.
        return $bastAda ? back() : to_route('distribusi.bast.index');
    }
}
