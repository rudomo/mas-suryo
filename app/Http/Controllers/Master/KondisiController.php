<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\KondisiRequest;
use App\Models\Kondisi;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KondisiController extends Controller
{
    public function index(): Response
    {
        $kondisis = Kondisi::query()
            ->withCount(['barangs' => fn ($query) => $query->withTrashed()])
            ->withExists(['riwayatSebelum', 'riwayatSesudah', 'distribusiSerah', 'distribusiKembali'])
            ->orderBy('kondisi')
            ->get()
            ->map(fn (Kondisi $kondisi) => [
                'id' => $kondisi->id,
                'kondisi' => $kondisi->kondisi,
                'used_count' => $kondisi->barangs_count,
                'is_sistem' => $kondisi->isSistem(),
                'in_use' => $kondisi->barangs_count > 0
                    || $kondisi->riwayat_sebelum_exists
                    || $kondisi->riwayat_sesudah_exists
                    || $kondisi->distribusi_serah_exists
                    || $kondisi->distribusi_kembali_exists,
            ]);

        return Inertia::render('master/Kondisi', [
            'kondisis' => $kondisis,
        ]);
    }

    public function store(KondisiRequest $request): RedirectResponse
    {
        Kondisi::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kondisi ditambahkan.']);

        return to_route('master.kondisi.index');
    }

    public function update(KondisiRequest $request, Kondisi $kondisi): RedirectResponse
    {
        if ($kondisi->isSistem()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Kondisi bawaan sistem tidak dapat diubah.',
            ]);

            return back();
        }

        $kondisi->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kondisi diperbarui.']);

        return to_route('master.kondisi.index');
    }

    public function destroy(Kondisi $kondisi): RedirectResponse
    {
        if ($kondisi->isSistem()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Kondisi bawaan sistem tidak dapat dihapus.',
            ]);

            return back();
        }

        if ($kondisi->isInUse()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Kondisi sedang digunakan dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $kondisi->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kondisi dihapus.']);

        return to_route('master.kondisi.index');
    }
}
