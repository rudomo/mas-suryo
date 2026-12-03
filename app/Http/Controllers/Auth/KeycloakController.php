<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PicInvite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

class KeycloakController extends Controller
{
    private const SCOPES = ['openid', 'profile', 'email'];

    /** Start a normal (non-invite) login. */
    public function redirect(Request $request): RedirectResponse
    {
        // A half-finished invitation must not capture a normal login.
        $request->session()->forget(['pic_invite_key', 'pic_invite_claims']);

        return Socialite::driver('keycloak')->scopes(self::SCOPES)->redirect();
    }

    /**
     * The one fixed redirect URI registered in Keycloak. With an invite in progress it keeps the
     * claims in the session for the confirmation page; otherwise it logs the person in.
     */
    public function callback(Request $request): RedirectResponse
    {
        $key = $request->session()->get('pic_invite_key');
        $inviteKey = is_string($key) ? $key : null;

        if ($inviteKey !== null) {
            $invite = PicInvite::findByKey($inviteKey);

            if (! $invite || ! $invite->isUsable()) {
                return redirect()->route('pic_invite.show', $inviteKey);
            }
        }

        try {
            $account = Socialite::driver('keycloak')->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail($inviteKey, 'Login dengan akun Kisara gagal atau dibatalkan. Silakan coba lagi.');
        }

        $claims = self::claims($account);

        if ($claims['sub'] === null || $claims['name'] === null || $claims['email'] === null) {
            return $this->fail($inviteKey, 'Data akun Kisara tidak lengkap (nama atau email kosong). Hubungi admin.');
        }

        if ($inviteKey === null) {
            return $this->login($request, $claims);
        }

        $request->session()->put('pic_invite_claims', $claims);

        return redirect()->route('pic_invite.konfirmasi', $inviteKey);
    }

    /** Normal login: only people who already have an account here; nobody is created. */
    /** Normal login: only people who already have an account here; nobody is created. */
    private function login(Request $request, array $claims): RedirectResponse
    {
        $user = User::matchKeycloak($claims);

        if (! $user) {
            return $this->fail(null, 'Akun Kisara Anda belum terdaftar di aplikasi ini. Hubungi admin atau teknisi.');
        }

        if ($user->keycloak_id !== null && $user->keycloak_id !== $claims['sub']) {
            return $this->fail(null, 'Akun ini sudah terhubung dengan akun Kisara yang lain. Hubungi admin.');
        }

        // Link the identity and sync profile fields from Kisara.
        $user->keycloak_id = $claims['sub'];
        $user->name = $claims['name'];
        $user->keycloak_skpd = $claims['skpd'];

        if (! User::where('email', $claims['email'])->where('id', '!=', $user->id)->exists()) {
            $user->email = $claims['email'];
        }

        if (! $user->nip && $claims['nip'] && ! User::where('nip', $claims['nip'])->where('id', '!=', $user->id)->exists()) {
            $user->nip = $claims['nip'];
        }

        if (! $user->jabatan && $claims['jabatan']) {
            $user->jabatan = $claims['jabatan'];
        }

        // The organisation's identity provider is the verification.
        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }

        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $picOnly = $user->hasRole('pic') && ! $user->hasAnyRole(['admin', 'teknisi']);

        return $picOnly
            ? redirect()->route('pic_portal.index')
            : redirect()->intended(route('dashboard'));
    }

    private function fail(?string $inviteKey, string $message): RedirectResponse
    {
        return $inviteKey !== null
            ? redirect()->route('pic_invite.show', $inviteKey)->with('pic_invite_error', $message)
            : redirect()->route('login')->with('login_error', $message);
    }

    /** @return array<string, mixed> */
    private static function claims(SocialiteUser $account): array
    {
        $raw = $account->getRaw();

        return [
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
