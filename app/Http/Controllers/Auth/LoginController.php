<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Colorful\Saas\Modules\Admin\Support\TwoFactorLogin;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->withCookie(Cookie::forget('selected_company'));
    }

    protected function authenticated(Request $request, $user)
    {
        if ($user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('account.suspended');
        }

        // 2FA activado: la contraseña sola no inicia sesión; el login muestra el modal del código (núcleo).
        // El negocio activo se elige al entrar: App\Listeners\SelectCompanyOnLogin.
        return app(TwoFactorLogin::class)->intercept($request, $user, $request->boolean('remember'));
    }
}
