<?php

namespace App\Services\Auth;

use App\User;
use Colorful\Saas\Modules\Admin\Support\TwoFactorAuthentication;
use Illuminate\Http\Request;

/**
 * Código 2FA en el login de Webnu (/login y «Continuar con Google»): si el usuario tiene el
 * 2FA activado, la contraseña (o Google) no inicia sesión. Se guarda un login pendiente en la
 * sesión y el login muestra un modal que pide el código. Solo al darlo se entra.
 */
class TwoFactorLoginGate
{
    private const KEY = 'webnu.2fa.pending';

    private const TTL_SECONDS = 300;

    public function __construct(private TwoFactorAuthentication $twoFactor) {}

    public function requiresCode(User $user): bool
    {
        return $this->twoFactor->isConfirmed($user);
    }

    public function begin(Request $request, User $user, bool $remember): void
    {
        $request->session()->put(self::KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
            'expires' => now()->addSeconds(self::TTL_SECONDS)->getTimestamp(),
        ]);
    }

    /** @return array{user: User, remember: bool}|null */
    public function pending(Request $request): ?array
    {
        $data = $request->session()->get(self::KEY);
        if (! is_array($data) || ($data['expires'] ?? 0) < now()->getTimestamp()) {
            return null;
        }
        $user = User::find($data['id'] ?? null);

        return $user ? ['user' => $user, 'remember' => (bool) ($data['remember'] ?? false)] : null;
    }

    public function hasExpired(Request $request): bool
    {
        return $request->session()->has(self::KEY) && $this->pending($request) === null;
    }

    public function verify(User $user, string $code): bool
    {
        return $this->twoFactor->verify($user, trim($code));
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }
}
