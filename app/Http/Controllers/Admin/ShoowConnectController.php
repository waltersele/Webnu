<?php

namespace App\Http\Controllers\Admin;

use App\Company;
use App\Http\Controllers\Controller;
use App\Services\ShoowBookingClient;
use App\Support\ShoowPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Conectar la carta con SHOOW en un clic, sin pegar claves.
 *
 * 1. start: manda al restaurante a SHOOW con los datos de la carta firmados y un state.
 * 2. En SHOOW entra en su cuenta (o la crea) y aprueba.
 * 3. callback: SHOOW vuelve con un código de un solo uso; se canjea de servidor a servidor
 *    por la clave, que se guarda cifrada. El restaurante nunca la ve.
 *
 * También se llega a start desde SHOOW → Mi cuenta → «Conectar con Webnu».
 */
class ShoowConnectController extends Controller
{
    public const SESSION_KEY = 'shoow_connect';

    public function start(Request $request): RedirectResponse
    {
        $company = $this->company($request);
        if ($company === null) {
            return redirect()->route('admin.companies.index');
        }

        if (! ShoowPartner::configured()) {
            return $this->backToPublish($company, 'shoow-error', 'La conexión con SHOOW no está disponible ahora mismo. Escríbenos y lo activamos.');
        }

        $state = Str::random(40);
        $request->session()->put(self::SESSION_KEY, ['state' => $state, 'company_id' => $company->id]);

        $prefill = array_filter([
            'company_id' => $company->id,
            'name' => $company->name,
            'email' => filled($company->email) ? $company->email : $request->user()->email,
            'phone' => filled($company->phone) ? $company->phone : $company->mobile_phone,
            'address' => $company->address,
            'postal_code' => $company->postal_code,
            'city' => $company->city,
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->away(ShoowPartner::url('/conectar/webnu').'?'.http_build_query([
            'prefill' => ShoowPartner::sign($prefill),
            'state' => $state,
        ]));
    }

    public function callback(Request $request, ShoowBookingClient $shoow): RedirectResponse
    {
        $pending = $request->session()->pull(self::SESSION_KEY);
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_array($pending) || ! is_string($state) || ! hash_equals((string) $pending['state'], $state)) {
            return redirect()->route('admin.companies.index');
        }

        $company = Company::query()->find($pending['company_id']);
        if ($company === null || $request->user()->cannot('update', $company)) {
            abort(403);
        }

        $result = is_string($code) ? $shoow->exchangeCode($code) : null;
        if ($result === null || (int) ($result['company_id'] ?? $company->id) !== (int) $company->id) {
            return $this->backToPublish($company, 'shoow-error', 'No hemos podido conectar con SHOOW. Vuelve a intentarlo.');
        }

        $company->shoow_api_key = $result['api_key'];
        $company->shoow_connected_at = now();
        $company->reservation = true;
        $company->save();

        $shoow->status($company, fresh: true);

        return $this->backToPublish($company, 'shoow-connected', $result['onboarding_complete']
            ? 'Conectado con SHOOW. Las reservas de tu carta llegan a tu panel.'
            : 'Conectado con SHOOW. Termina tu alta en SHOOW (horario y aforo) para empezar a recibir reservas.');
    }

    /** La carta indicada (?company=), la seleccionada en el panel o la primera del usuario. */
    private function company(Request $request): ?Company
    {
        $user = $request->user();

        if ($request->filled('company')) {
            $company = Company::query()->find((int) $request->query('company'));
            abort_if($company === null || $user->cannot('update', $company), 403);

            return $company;
        }

        $owned = Company::query()->where('user_id', $user->id)->orderBy('name');
        $selected = (int) $request->cookie('selected_company');

        return ($selected > 0 ? (clone $owned)->whereKey($selected)->first() : null) ?? $owned->first();
    }

    private function backToPublish(Company $company, string $flash, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.companies.edit', ['company' => $company, 'step' => 'publish'])
            ->with($flash, $message);
    }
}
