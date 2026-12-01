<?php

namespace App\Support;

use App\Company;
use App\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;

/**
 * Elige el negocio activo al entrar (cookie selected_company). Compartido por el login con
 * contraseña y el paso del código 2FA.
 */
class SelectedCompanyCookie
{
    public static function rememberFor(User $user): void
    {
        $ownedCompanies = Company::where('user_id', $user->id)->orderBy('name')->get();
        $selectedId = Cookie::get('selected_company');

        if ($selectedId && $ownedCompanies->contains('id', (int) $selectedId)) {
            $value = $selectedId;
        } elseif ($ownedCompanies->isNotEmpty()) {
            $value = $ownedCompanies->first()->id;
            Cookie::queue(Cookie::forever('selected_company', $value));
        } else {
            $value = null;
            Cookie::queue(Cookie::forget('selected_company'));
        }

        View::share('selected_company', $value);
        View::share('available_companies', $ownedCompanies);
    }
}
