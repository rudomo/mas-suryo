<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\TarikRequest;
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
            $bast = $penarikan->tarik($request->user(), $request->dataForService());
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['tarik' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bast->wasRecentlyCreated
                ? 'Penarikan disimpan sebagai draft BAST '.$bast->nomor_bast.'.'
                : 'Perangkat ditambahkan ke draft BAST '.$bast->nomor_bast.'.',
        ]);

        return back();
    }
}
