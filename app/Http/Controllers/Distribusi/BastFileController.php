<?php

namespace App\Http\Controllers\Distribusi;

// use App\Enums\StatusBast;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\BastFileRequest;
use App\Models\Bast;
use App\Models\BastFileLog;
use App\Services\Distribusi\BastBelumBisaSelesaiException;
use App\Services\Distribusi\BastFileService;
use App\Services\Distribusi\DistribusiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BastFileController extends Controller
{
    /** Menampilkan berkas BAST (inline untuk pratinjau; ?unduh=1 untuk mengunduh). */
    public function show(Request $request, Bast $bast): StreamedResponse
    {
        abort_if($bast->file_path === null, 404);

        return $this->kirim($bast->file_path, $bast->file_nama, $bast->file_mime, $request->boolean('unduh'));
    }

    /** Mengunggah berkas; juga dipakai untuk "Upload dan Selesai" dan unggah ulang setelah selesai. */
    public function store(BastFileRequest $request, Bast $bast, BastFileService $berkas): RedirectResponse
    {
        $sudahSelesai = $bast->sudahSelesai();
        $selesai = $request->boolean('selesai');

        try {
            // The returned BAST carries a number typed in the dialog (kehilangan letter).
            $bast = $berkas->unggah(
                $bast,
                $request->user(),
                $request->file('file'),
                $request->input('alasan'),
                $selesai,
                $request->input('nomor_surat'),
            );
        } catch (DistribusiException $e) {
            $this->gagal($e);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match (true) {
                $selesai => $bast->sebutan().' diselesaikan.',
                $sudahSelesai => 'Berkas '.$bast->sebutan().' diganti. Berkas lama tersimpan di log.',
                default => 'Berkas '.$bast->sebutan().' diunggah.',
            },
        ]);

        return back();
    }

    /** Menghapus berkas dari BAST terunggah (kembali menjadi draft). */
    public function destroy(Bast $bast, BastFileService $berkas): RedirectResponse
    {
        try {
            $berkas->hapusBerkas($bast);
        } catch (DistribusiException $e) {
            $this->gagal($e);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berkas '.$bast->sebutan().' dihapus. Kembali menjadi draft.',
        ]);

        return back();
    }

    /** Menyelesaikan BAST terunggah. */
    public function selesai(Request $request, Bast $bast, BastFileService $berkas): RedirectResponse
    {
        try {
            $berkas->selesaikan($bast, $request->user());
        } catch (DistribusiException $e) {
            $this->gagal($e);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bast->sebutan().' diselesaikan.',
        ]);

        return back();
    }

    /** Mengunduh berkas lama yang sudah diganti (hanya admin, lewat permission bast.file_log). */
    public function lama(Bast $bast, BastFileLog $log): StreamedResponse
    {
        abort_unless($log->bast_id === $bast->id, 404);

        return $this->kirim($log->file_path, $log->file_nama, $log->file_mime, true);
    }

    /**
     * Pesan dengan beberapa baris tetap satu string yang digabung "\n" di bawah satu kunci
     * (Inertia hanya membagikan pesan pertama per kunci). Penyerahan yang diblokir karena ada
     * perangkat bukan Baik memakai kunci sendiri supaya dialog bisa menampilkannya khusus.
     *
     * @throws ValidationException
     */
    private function gagal(DistribusiException $e): never
    {
        $kunci = $e instanceof BastBelumBisaSelesaiException ? 'bast_blokir' : 'bast';

        throw ValidationException::withMessages([$kunci => $e->getMessage()]);
    }

    private function kirim(string $path, ?string $nama, ?string $mime, bool $unduh): StreamedResponse
    {
        $disk = Storage::disk(BastFileService::DISK);

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $nama ?: basename($path), [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $unduh ? 'attachment' : 'inline');
    }
}
