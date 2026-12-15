<?php

namespace App\Services\Pic;

use App\Enums\TipeBast;
use App\Models\Bast;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * BAST yang boleh dilihat seorang PIC di portal.
 *
 * Milik PIC: BAST atas nama salah satu baris pics miliknya (termasuk yang sudah dihapus lunak,
 * jadi riwayat tetap terlihat setelah pindah PD), atau BAST dari PD tempat ia sekarang bertugas.
 * Terlihat: penyerahan dan penarikan hanya setelah selesai; surat kehilangan di semua status.
 */
class PicBastService
{
    public const PER_PAGE = 10;

    public function query(User $user): Builder
    {
        $pdSekarang = $user->pics()->latest('id')->value('perangkat_daerah_id');
        $picSaya = Pic::query()->withTrashed()->where('user_id', $user->id)->select('id');

        return Bast::query()
            ->where(function (Builder $q) use ($picSaya, $pdSekarang): void {
                $q->whereIn('basts.pic_id', $picSaya)
                    ->when($pdSekarang, fn (Builder $w) => $w->orWhere('basts.perangkat_daerah_id', $pdSekarang));
            })
            ->where(function (Builder $q): void {
                $q->where('basts.tipe', TipeBast::Kehilangan->value)
                    ->orWhereNotNull('basts.closed_at');
            });
    }

    public function milik(User $user, Bast $bast): bool
    {
        return $this->query($user)->whereKey($bast->getKey())->exists();
    }

    /** Props untuk portal: daftar BAST (10 per halaman) dan filter tipe/PD. */
    public function daftar(User $user, Request $request): array
    {
        $tipe = TipeBast::tryFrom((string) $request->input('tipe'));

        // PD yang muncul di BAST milik PIC ini (nama dari snapshot BAST).
        $pds = $this->query($user)->toBase()
            ->selectRaw('basts.perangkat_daerah_id as id, MAX(basts.perangkat_daerah_nama) as nama')
            ->groupBy('basts.perangkat_daerah_id')
            ->orderBy('nama')
            ->get()
            ->map(fn ($r): array => ['id' => (int) $r->id, 'nama' => $r->nama])
            ->values();

        $pd = $request->integer('pd') ?: null;
        if ($pd !== null && ! $pds->contains('id', $pd)) {
            $pd = null;
        }

        $paginator = $this->query($user)
            ->with([
                'distribusiSerah.bastKembali:id,closed_at',
                'hilangs:id,bast_id,aktif',
            ])
            ->when($tipe, fn (Builder $q) => $q->where('basts.tipe', $tipe->value))
            ->when($pd, fn (Builder $q) => $q->where('basts.perangkat_daerah_id', $pd))
            ->orderByDesc('basts.tanggal')
            ->orderByDesc('basts.id')
            ->paginate(self::PER_PAGE);

        return [
            'basts' => [
                'data' => $paginator->getCollection()->map(fn (Bast $b): array => [
                    'id' => $b->id,
                    // Null while a kehilangan letter has no number yet.
                    'nomor_bast' => $b->nomorTampil(),
                    'tanggal' => $b->tanggal?->toDateString(),
                    'tipe' => $b->tipe->value,
                    'tipe_label' => $b->tipe->label(),
                    'status' => $b->status()->value,
                    'status_label' => $b->status()->label(),
                    'perangkat_daerah_nama' => $b->perangkat_daerah_nama,
                    // Signed file: only after Selesai. Word letter: only a kehilangan that is not Selesai yet.
                    'bisa_unduh_berkas' => $b->sudahSelesai() && $b->file_path !== null,
                    'bisa_unduh_surat' => $b->tipe === TipeBast::Kehilangan && ! $b->sudahSelesai(),
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'tipe' => $tipe?->value ?? '',
                'pd' => $pd ? (string) $pd : '',
            ],
            'tipeOptions' => collect(TipeBast::cases())
                ->map(fn (TipeBast $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
            // The PD filter only shows when the PIC has BASTs under more than one PD.
            'pdOptions' => $pds->count() > 1 ? $pds : [],
        ];
    }
}
