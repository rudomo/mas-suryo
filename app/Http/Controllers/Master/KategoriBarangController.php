<?php

namespace App\Http\Controllers\Master;

use App\Enums\TipeKategori;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\KategoriBarangRequest;
use App\Models\KategoriBarang;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KategoriBarangController extends Controller
{
    public function index(): Response
    {
        // Soft-deleted rows still hold the foreign key, so they count as "in use".
        $kategoris = KategoriBarang::query()
            ->withCount([
                'barangs' => fn ($query) => $query->withTrashed(),
                'barangHabisPakais' => fn ($query) => $query->withTrashed(),
            ])
            ->orderBy('tipe')
            ->orderBy('nama')
            ->get()
            ->map(fn (KategoriBarang $kategori) => [
                'id' => $kategori->id,
                'nama' => $kategori->nama,
                'tipe' => $kategori->tipe->value,
                'icon' => $kategori->icon,
                'used_count' => $kategori->barangs_count + $kategori->barang_habis_pakais_count,
            ]);

        return Inertia::render('master/Kategori', [
            'kategoris' => $kategoris,
            'tipeOptions' => collect(TipeKategori::cases())
                ->map(fn (TipeKategori $tipe) => [
                    'value' => $tipe->value,
                    'label' => $tipe->label(),
                ])
                ->values(),
        ]);
    }

    public function store(KategoriBarangRequest $request): RedirectResponse
    {
        KategoriBarang::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori ditambahkan.']);

        return to_route('master.kategori.index');
    }

    public function update(KategoriBarangRequest $request, KategoriBarang $kategori): RedirectResponse
    {
        $data = $request->validated();

        if ($data['tipe'] !== $kategori->tipe->value && $this->isInUse($kategori)) {
            return back()->withErrors([
                'tipe' => 'Tipe tidak dapat diubah karena kategori sedang digunakan.',
            ]);
        }

        $kategori->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori diperbarui.']);

        return to_route('master.kategori.index');
    }

    public function destroy(KategoriBarang $kategori): RedirectResponse
    {
        if ($this->isInUse($kategori)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Kategori sedang digunakan dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $kategori->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori dihapus.']);

        return to_route('master.kategori.index');
    }

    private function isInUse(KategoriBarang $kategori): bool
    {
        return $kategori->barangs()->withTrashed()->exists()
            || $kategori->barangHabisPakais()->withTrashed()->exists();
    }
}
