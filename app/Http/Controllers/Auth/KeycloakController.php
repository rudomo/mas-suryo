<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PicInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class KeycloakController extends Controller
{
    /**
     * The one fixed redirect URI registered in Keycloak. For now it only serves the PIC
     * invite flow (the invite key was stored in the session by PublicPicInviteController::masuk).
     * Claims are kept in the session only; nothing is saved until the person presses Setuju.
     */
    public function callback(Request $request): RedirectResponse
    {
        $key = $request->session()->get('pic_invite_key');

        // No invite in progress: the PIC portal login is built in a later step.
        if (! is_string($key)) {
            return redirect()->route('home');
        }

        $invite = PicInvite::findByKey($key);

        if (! $invite || ! $invite->isUsable()) {
            return redirect()->route('pic_invite.show', $key);
        }

        try {
            $account = Socialite::driver('keycloak')->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail($key, 'Login dengan akun Kisara gagal atau dibatalkan. Silakan coba lagi.');
        }

        $raw = $account->getRaw();

        $claims = [
            'sub' => self::clean($raw['sub'] ?? $account->getId()),
            'name' => self::clean($raw['name'] ?? $account->getName()),
            'email' => self::clean($raw['email'] ?? $account->getEmail()),
            'email_verified' => (bool) ($raw['email_verified'] ?? false),
            'nip' => self::clean($raw['preferred_username'] ?? null),
            'jabatan' => self::clean($raw['jabatan'] ?? null),
            'telp' => self::clean($raw['telepon'] ?? null),
            'unit' => self::clean($raw['unit'] ?? null),
            'skpd' => self::clean($raw['skpd'] ?? null),
        ];

        if ($claims['sub'] === null || $claims['name'] === null || $claims['email'] === null) {
            return $this->fail($key, 'Data akun Kisara tidak lengkap (nama atau email kosong). Hubungi admin.');
        }

        $request->session()->put('pic_invite_claims', $claims);

        return redirect()->route('pic_invite.konfirmasi', $key);
    }

    private function fail(string $key, string $message): RedirectResponse
    {
        return redirect()->route('pic_invite.show', $key)->with('pic_invite_error', $message);
    }

    private static function clean(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
