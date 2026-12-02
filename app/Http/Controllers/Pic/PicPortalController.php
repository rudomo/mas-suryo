<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\Pic;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PicPortalController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('pic_portal/Index', [
            'akun' => [
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $user->nip,
                'jabatan' => $user->jabatan,
            ],
            'pics' => $user->pics()
                ->with('perangkatDaerah:id,nama')
                ->get()
                ->map(fn (Pic $pic) => [
                    'id' => $pic->id,
                    'perangkat_daerah_nama' => $pic->perangkatDaerah?->nama,
                    'jabatan' => $pic->jabatan,
                    'unit' => $pic->unit,
                    'telp' => $pic->telp,
                ])
                ->values(),
        ]);
    }
}
