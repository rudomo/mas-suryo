<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use App\Services\Pic\PicBastService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PicPortalController extends Controller
{
    public function index(Request $request, PicBastService $daftarBast): Response
    {
        $user = $request->user();

        // A person is PIC for one perangkat daerah only (the active, non-deleted placement).
        $pic = $user->pics()
            ->with('perangkatDaerah:id,nama')
            ->latest('id')
            ->first();

        // Warn when Kisara says the person is in another PD than their PIC record.
        // Unknown (no stored skpd yet, or no placement) never warns.
        $mismatch = $pic !== null
            && $user->keycloak_skpd !== null
            && ! PerangkatDaerah::namesMatch($pic->perangkatDaerah?->nama, $user->keycloak_skpd);

        return Inertia::render('pic_portal/Index', [
            'akun' => [
                'name' => $user->name,
                'jabatan' => $user->jabatan,
            ],
            'pic' => $pic ? [
                'jabatan' => $pic->jabatan ?: $user->jabatan,
                'perangkat_daerah_nama' => $pic->perangkatDaerah?->nama,
            ] : null,
            'mismatch' => $mismatch,
            'keycloakPd' => $mismatch ? $user->keycloak_skpd : null,
            ...$daftarBast->daftar($user, $request),
        ]);
    }
}
