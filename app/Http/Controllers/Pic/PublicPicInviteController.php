<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\Pic;
use App\Models\PicInvite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;

class PublicPicInviteController extends Controller
{
    private const ACCEPT_ERRORS = [
        'tidak_aktif' => 'Undangan ini sudah tidak aktif.',
        'sudah_pic' => 'Anda sudah terdaftar sebagai PIC di perangkat daerah ini.',
        'bentrok' => 'Akun ini sudah terhubung dengan akun Kisara yang lain. Hubungi admin.',
        'email_dipakai' => 'Email akun Kisara sudah dipakai akun lain di aplikasi ini dan belum terverifikasi. Hubungi admin.',
    ];

    public function show(Request $request, string $key): Response
    {
        $active = $this->active($key);
        $found = PicInvite::findByKey($key);

        $state = $active
            ? 'aktif'
            : ($found && $found->status() !== 'aktif' ? $found->status() : 'tidak_valid');

        return Inertia::render('pic_invite/Landing', [
            'inviteKey' => $key,
            'state' => $state,
            'invite' => $active ? [
                'perangkat_daerah_nama' => $active->perangkatDaerah->nama,
                'creator_name' => $active->creator?->name,
                'valid_until' => $active->valid_until->toIso8601String(),
            ] : null,
            'error' => $request->session()->get('pic_invite_error'),
        ]);
    }

    /** Remember which invite is in progress, then go to Keycloak (callback: KeycloakController). */
    public function masuk(Request $request, string $key): RedirectResponse
    {
        if (! $this->active($key)) {
            return redirect()->route('pic_invite.show', $key);
        }

        $request->session()->put('pic_invite_key', $key);
        $request->session()->forget('pic_invite_claims');

        return Socialite::driver('keycloak')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function konfirmasi(Request $request, string $key): Response|RedirectResponse
    {
        $invite = $this->active($key);
        $claims = $this->claimsFor($request, $key);

        if (! $invite || ! $claims) {
            return redirect()->route('pic_invite.show', $key);
        }

        $mismatch = $this->mismatch($invite->perangkatDaerah->nama, $claims['skpd']);

        // Only relevant when the PD matches: the person's other placements are outdated.
        $pindahDari = $mismatch
            ? []
            : $this->otherPlacements(User::matchKeycloak($claims), $invite->perangkat_daerah_id)
                ->map(fn (Pic $pic) => $pic->perangkatDaerah?->nama)
                ->filter()
                ->values()
                ->all();

        return Inertia::render('pic_invite/Konfirmasi', [
            'inviteKey' => $key,
            'perangkatDaerah' => $invite->perangkatDaerah->nama,
            'akun' => Arr::only($claims, ['name', 'email', 'nip', 'jabatan', 'unit', 'telp']),
            'skpd' => $claims['skpd'],
            'mismatch' => $mismatch,
            'pindahDari' => $pindahDari,
        ]);
    }

    public function setuju(Request $request, string $key): RedirectResponse
    {
        $invite = $this->active($key);
        $claims = $this->claimsFor($request, $key);

        if (! $invite || ! $claims) {
            return redirect()->route('pic_invite.show', $key);
        }

        // A mismatch blocks Setuju (checked here as well, so a disabled button cannot be bypassed).
        if ($this->mismatch($invite->perangkatDaerah->nama, $claims['skpd'])) {
            return back()->withErrors([
                'setuju' => 'Instansi pada akun Kisara Anda tidak sama dengan instansi undangan ini.',
            ]);
        }

        $outcome = DB::transaction(fn () => $this->accept($invite->id, $claims));

        if (is_string($outcome)) {
            return back()->withErrors(['setuju' => self::ACCEPT_ERRORS[$outcome]]);
        }

        $request->session()->forget(['pic_invite_key', 'pic_invite_claims']);
        $request->session()->flash('pic_invite_result', [
            'hasil' => 'disetujui',
            'perangkatDaerah' => $invite->perangkatDaerah->nama,
        ]);

        return redirect()->route('pic_invite.selesai');
    }

    /** Batal is permanent: the invite is used up and nothing is created. */
    public function batal(Request $request, string $key): RedirectResponse
    {
        $invite = $this->active($key);
        $claims = $this->claimsFor($request, $key);

        if (! $invite || ! $claims) {
            return redirect()->route('pic_invite.show', $key);
        }

        DB::transaction(function () use ($invite) {
            $locked = PicInvite::whereKey($invite->id)->lockForUpdate()->firstOrFail();

            if ($locked->isUsable()) {
                $locked->update(['used_at' => now(), 'result' => 'declined']);
            }
        });

        $request->session()->forget(['pic_invite_key', 'pic_invite_claims']);
        $request->session()->flash('pic_invite_result', [
            'hasil' => 'dibatalkan',
            'perangkatDaerah' => $invite->perangkatDaerah->nama,
        ]);

        return redirect()->route('pic_invite.selesai');
    }

    public function selesai(Request $request): Response|RedirectResponse
    {
        $result = $request->session()->get('pic_invite_result');

        if (! is_array($result)) {
            return redirect()->route('home');
        }

        return Inertia::render('pic_invite/Selesai', $result);
    }

    /** The invite for this key, only if it is still usable and its perangkat daerah exists. */
    private function active(string $key): ?PicInvite
    {
        $invite = PicInvite::findByKey($key);

        if (! $invite || ! $invite->isUsable()) {
            return null;
        }

        $invite->load('perangkatDaerah', 'creator');

        return $invite->perangkatDaerah ? $invite : null;
    }

    /** The Keycloak claims, only when they belong to this very invite. */
    private function claimsFor(Request $request, string $key): ?array
    {
        if ($request->session()->get('pic_invite_key') !== $key) {
            return null;
        }

        $claims = $request->session()->get('pic_invite_claims');

        return is_array($claims) ? $claims : null;
    }

    private function mismatch(string $perangkatDaerah, ?string $skpd): bool
    {
        if ($skpd === null) {
            return true;
        }

        return Str::upper(Str::squish($perangkatDaerah)) !== Str::upper(Str::squish($skpd));
    }

    /** The person's active PIC placements in OTHER perangkat daerah (outdated after a transfer). */
    private function otherPlacements(?User $user, int $perangkatDaerahId): Collection
    {
        if (! $user) {
            return collect();
        }

        return Pic::query()
            ->with(['perangkatDaerah' => fn ($q) => $q->withTrashed()])
            ->where('user_id', $user->id)
            ->where('perangkat_daerah_id', '!=', $perangkatDaerahId)
            ->get();
    }

    /** Runs inside a transaction. Returns the Pic, or an error code from ACCEPT_ERRORS. */
    private function accept(int $inviteId, array $claims): Pic|string
    {
        $invite = PicInvite::whereKey($inviteId)->lockForUpdate()->firstOrFail();

        if (! $invite->isUsable()) {
            return 'tidak_aktif';
        }

        $user = $this->matchUser($claims);

        if ($user && $user->keycloak_id !== null && $user->keycloak_id !== $claims['sub']) {
            return 'bentrok';
        }

        if (! $user && User::where('email', $claims['email'])->exists()) {
            return 'email_dipakai';
        }

        if ($user) {
            // Existing staff: link the Keycloak identity, never overwrite name or email.
            $user->keycloak_id = $claims['sub'];

            if (! $user->nip && $claims['nip'] && ! User::where('nip', $claims['nip'])->where('id', '!=', $user->id)->exists()) {
                $user->nip = $claims['nip'];
            }

            if (! $user->jabatan && $claims['jabatan']) {
                $user->jabatan = $claims['jabatan'];
            }
        } else {
            $user = new User([
                'name' => $claims['name'],
                'email' => $claims['email'],
                'nip' => $claims['nip'],
                'jabatan' => $claims['jabatan'],
                'keycloak_id' => $claims['sub'],
            ]);

            if ($claims['email_verified']) {
                $user->email_verified_at = now();
            }
        }

        $user->save();

        // Transfer: the PD matches Kisara, so placements elsewhere are outdated.
        // Soft delete keeps them (and their BASTs) as inactive history.
        $this->otherPlacements($user, $invite->perangkat_daerah_id)
            ->each(fn (Pic $old) => $old->delete());

        $pic = Pic::withTrashed()
            ->where('perangkat_daerah_id', $invite->perangkat_daerah_id)
            ->where('user_id', $user->id)
            ->first();

        if ($pic && ! $pic->trashed()) {
            return 'sudah_pic';
        }

        $data = [
            'nip' => $claims['nip'],
            'jabatan' => $claims['jabatan'],
            'telp' => $claims['telp'],
            'unit' => $claims['unit'],
        ];

        if ($pic) {
            $pic->restore();
            $pic->update($data);
        } else {
            $pic = Pic::create($data + [
                'perangkat_daerah_id' => $invite->perangkat_daerah_id,
                'user_id' => $user->id,
            ]);
        }

        $user->assignRole('pic');

        $invite->update([
            'used_at' => now(),
            'result' => 'accepted',
            'pic_id' => $pic->id,
        ]);

        return $pic;
    }

    /** keycloak_id first, then a verified email, then the NIP (users.nip is unique). */
    private function matchUser(array $claims): ?User
    {
        return User::matchKeycloak($claims);
    }
}
