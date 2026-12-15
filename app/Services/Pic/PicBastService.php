<?php

namespace App\Services\Pic;

use App\Enums\TipeBast;
use App\Models\Bast;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * BAST yang boleh dilihat seorang PIC di portal, dalam dua daftar yang tidak saling tumpang tindih:
 * - atas nama PIC: pic_id salah satu baris pics miliknya (termasuk yang sudah dihapus lunak, jadi
 *   riwayat tetap terlihat setelah pindah PD);
 * - lainnya di PD sekarang: BAST dari PD tempat ia sekarang bertugas yang bukan atas namanya.
 * Terlihat: penyerahan dan penarikan hanya setelah selesai; surat kehilangan di semua status.
 */
class PicBastService
{
    public const PER_PAGE = 10;

    /** Semua BAST yang boleh dilihat (gabungan kedua daftar); dipakai untuk pemeriksaan unduhan. */
    public function query(User $user): Builder
    {
        $pdSekarang = $this->pdSekarang($user);

        return $this->terlihat(Bast::query())
            ->where(function (Builder $q) use ($user, $pdSekarang): void {
                $q->whereIn('basts.pic_id', $this->picSaya($user))
                    ->when($pdSekarang, fn (Builder $w) => $w->orWhere('basts.perangkat_daerah_id', $pdSekarang));
            });
    }

    /** Daftar 1: BAST atas nama PIC ini. */
    public function queryMilikSaya(User $user): Builder
    {
        return $this->terlihat(Bast::query())
            ->whereIn('basts.pic_id', $this->picSaya($user));
    }

    /** Daftar 2: BAST di PD sekarang yang bukan atas nama PIC ini (kosong bila belum bertugas di PD mana pun). */
    public function queryPdSaya(User $user): Builder
    {
        $pdSekarang = $this->pdSekarang($user);

        if ($pdSekarang === null) {
            return $this->terlihat(Bast::query())->whereRaw('1 = 0');
        }

        return $this->terlihat(Bast::query())
            ->where('basts.perangkat_daerah_id', $pdSekarang)
            ->whereNotIn('basts.pic_id', $this->picSaya($user));
    }

    public function milik(User $user, Bast $bast): bool
    {
        return $this->query($user)->whereKey($bast->getKey())->exists();
    }

    /** Props untuk portal: dua daftar BAST (10 per halaman, halaman sendiri-sendiri) dan filternya. */
    public function daftar(User $user, Request $request): array
    {
        $tipe = TipeBast::tryFrom((string) $request->input('tipe'));
        $tipePd = TipeBast::tryFrom((string) $request->input('tipe_pd'));

        // PD yang muncul di BAST atas nama PIC ini (nama dari snapshot BAST).
        $pds = $this->queryMilikSaya($user)->toBase()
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

        $pdSekarang = $this->pdSekarang($user);

        return [
            'basts' => $this->halaman($this->queryMilikSaya($user), $tipe, $pd, 'page'),
            'bastsPd' => $this->halaman($this->queryPdSaya($user), $tipePd, null, 'page_pd'),
            'pdSekarang' => $pdSekarang === null
                ? null
                : PerangkatDaerah::query()->withTrashed()->whereKey($pdSekarang)->value('nama'),
            'filters' => [
                'tipe' => $tipe?->value ?? '',
                'pd' => $pd ? (string) $pd : '',
                'tipe_pd' => $tipePd?->value ?? '',
            ],
            'tipeOptions' => collect(TipeBast::cases())
                ->map(fn (TipeBast $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
            // The PD filter (list 1 only) shows when the PIC has BASTs under more than one PD.
            'pdOptions' => $pds->count() > 1 ? $pds : [],
        ];
    }

    private function pdSekarang(User $user): ?int
    {
        $pd = $user->pics()->latest('id')->value('perangkat_daerah_id');

        return $pd === null ? null : (int) $pd;
    }

    /** Subquery: id semua baris pics milik user, termasuk yang sudah dihapus lunak. */
    private function picSaya(User $user): Builder
    {
        return Pic::query()->withTrashed()->where('user_id', $user->id)->select('id');
    }

    /** Penyerahan dan penarikan hanya setelah selesai; kehilangan di semua status. */
    private function terlihat(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('basts.tipe', TipeBast::Kehilangan->value)
                ->orWhereNotNull('basts.closed_at');
        });
    }

    private function halaman(Builder $query, ?TipeBast $tipe, ?int $pd, string $namaHalaman): array
    {
        $paginator = $query
            ->with([
                'distribusiSerah.bastKembali:id,closed_at',
                'hilangs:id,bast_id,aktif',
            ])
            ->when($tipe, fn (Builder $q) => $q->where('basts.tipe', $tipe->value))
            ->when($pd, fn (Builder $q) => $q->where('basts.perangkat_daerah_id', $pd))
            ->orderByDesc('basts.tanggal')
            ->orderByDesc('basts.id')
            ->paginate(self::PER_PAGE, ['*'], $namaHalaman);

        return [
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
                // For the preview dialog (same shape as the admin side); only once the signed file is final.
                'file' => $b->sudahSelesai() && $b->file_path !== null
                    ? ['nama' => $b->file_nama, 'mime' => $b->file_mime, 'ukuran' => $b->file_ukuran]
                    : null,
            ])->values(),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
        ];
    }
}
