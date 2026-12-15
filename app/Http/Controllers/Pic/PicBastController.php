<?php

namespace App\Http\Controllers\Pic;

use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Services\Distribusi\BastFileService;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\SuratKehilanganDokumen;
use App\Services\Pic\PicBastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PicBastController extends Controller
{
    private const MIME_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Berkas bertanda tangan, hanya setelah BAST selesai (inline untuk pratinjau; ?unduh=1 untuk mengunduh). */
    public function berkas(Request $request, Bast $bast, PicBastService $akses): StreamedResponse
    {
        abort_unless($akses->milik($request->user(), $bast), 404);
        abort_if(! $bast->sudahSelesai() || $bast->file_path === null, 404);

        $disk = Storage::disk(BastFileService::DISK);

        abort_unless($disk->exists($bast->file_path), 404);

        return $disk->response($bast->file_path, $bast->file_nama ?: basename($bast->file_path), [
            'Content-Type' => $bast->file_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $request->boolean('unduh') ? 'attachment' : 'inline');
    }

    /** Surat kehilangan (Word) untuk PIC, hanya selama belum selesai; sesudahnya yang diunduh berkas bertanda tangan. */
    public function surat(Request $request, Bast $bast, PicBastService $akses, SuratKehilanganDokumen $dokumen): BinaryFileResponse
    {
        abort_unless($akses->milik($request->user(), $bast), 404);
        abort_unless($bast->tipe === TipeBast::Kehilangan, 404);
        abort_if($bast->sudahSelesai(), 403, 'Surat ini sudah selesai. Unduh berkas yang sudah ditandatangani.');

        try {
            $hasil = $dokumen->buat($bast);
        } catch (DistribusiException $e) {
            abort(422, $e->getMessage());
        }

        return response()
            ->download($hasil['path'], $hasil['nama'], ['Content-Type' => self::MIME_DOCX])
            ->deleteFileAfterSend(true);
    }
}
