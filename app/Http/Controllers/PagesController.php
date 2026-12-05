<?php

namespace App\Http\Controllers;

use App\Company;
use App\Http\Controllers\Concerns\PreparesLandingPage;
use App\Http\Controllers\Concerns\ShowsSuspendedPublicPage;
use App\PlatformSetting;
use App\Services\CartaExpress\HumanCheck;
use App\Services\MenuService;
use App\Services\PublicUrlRedirectService;
use App\Services\MenuLocaleService;
use App\Services\ShoowBookingClient;
use App\Services\UserPlanService;
use App\Support\LandingLocale;
use Colorful\Saas\Modules\Analytics\LeadCapture;
use Colorful\Saas\Modules\Analytics\LeadForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Traits\Localizable;

class PagesController extends Controller
{
    use PreparesLandingPage;
    use ShowsSuspendedPublicPage;
    use Localizable;

    /**
     * Nueva URL pública: /{companySlug}
     */
    public function publicCompanyHub(MenuService $menuService, Request $request, string $companySlug)
    {
        return $this->see_menu($menuService, $request, null, $companySlug);
    }

    /**
     * Nueva URL pública: /{companySlug}/{menuSlug}
     */
    public function publicCompanyMenu(string $companySlug, string $menuSlug)
    {
        if ($redirect = app(PublicUrlRedirectService::class)->resolveFromRequest(request())) {
            return redirect($redirect, 301);
        }

        $company = Company::where('slug', $companySlug)
            ->with('user')
            ->first();

        if (! $company) {
            // Compat: antiguo formato /{ownerSlug}/{companySlug} (sin prefijo /carta/).
            // Si el primer segmento es un owner y el segundo una company suya,
            // redirigimos al nuevo canónico /{companySlug}.
            $legacyCompany = Company::where('slug', $menuSlug)
                ->whereHas('user', function ($q) use ($companySlug) {
                    $q->where('slug', $companySlug);
                })
                ->first();

            if ($legacyCompany) {
                $qs = request()->getQueryString();
                $to = route('public.company', ['companySlug' => $legacyCompany->slug]);

                return redirect($to . ($qs ? '?' . $qs : ''), 301);
            }

            abort(404);
        }

        return $this->renderPublicMenu($company, $menuSlug, optional($company->user)->slug);
    }

    /**
     * «/» es la portada en español (webnu.es) y la versión por defecto para
     * Google. Si el visitante prefiere otro idioma (elección guardada o idioma
     * del navegador), se le lleva a su carpeta: /en, /fr, /de, /it, /ca.
     */
    public function index(Request $request)
    {
        $default = LandingLocale::default();
        $query = $request->query('lang');

        // Direcciones antiguas ?lang=xx → su carpeta. ?lang=es guarda la elección.
        if (is_string($query) && LandingLocale::isSupported($query)) {
            $rest = $request->except('lang');
            $suffix = $rest ? '?' . http_build_query($rest) : '';

            if ($query === $default) {
                return redirect(url('/') . $suffix, 302)
                    ->withCookie($this->landingLocaleCookie($default));
            }

            return redirect(LandingLocale::homeUrl($query) . $suffix, 301);
        }

        $preferred = LandingLocale::preferred($request);
        if ($preferred !== $default) {
            $suffix = $request->getQueryString() ? '?' . $request->getQueryString() : '';

            return redirect(LandingLocale::homeUrl($preferred) . $suffix, 302)
                ->header('Vary', 'Accept-Language, Cookie');
        }

        return $this->renderLandingHome($request, $default)
            ->header('Vary', 'Accept-Language, Cookie');
    }

    /** Portada en /en, /fr, /de, /it, /ca. */
    public function localizedHome(MenuService $menuService, Request $request, string $landingLocale)
    {
        // Red de seguridad: si una carta antigua ya usaba este slug, sigue funcionando.
        if (Company::where('slug', $landingLocale)->exists()) {
            return $this->publicCompanyHub($menuService, $request, $landingLocale);
        }

        return $this->renderLandingHome($request, $landingLocale);
    }

    private function renderLandingHome(Request $request, string $locale)
    {
        $data = array_merge(
            $this->landingViewData($request, $locale),
            ['contactPublicEmail' => PlatformSetting::contactPublicEmail()]
        );

        return response()->view('landing-preview', $data)
            ->withCookie($this->landingLocaleCookie($locale));
    }

    private function landingLocaleCookie(string $locale)
    {
        return cookie(LandingLocale::cookieName(), $locale, 60 * 24 * 365, null, null, false, false);
    }

    public function landingPreview()
    {
        return redirect()->route('home', [], 301);
    }

    public function see_menu(MenuService $menuService, Request $request, $ownerSlug, $companySlug = null)
    {
        if ($redirect = app(PublicUrlRedirectService::class)->resolveFromRequest($request)) {
            return redirect($redirect, 301);
        }

        // Compatibilidad: si solo se recibe un argumento (uso legacy directo),
        // tratamos el primero como companySlug y dejamos ownerSlug a null.
        if ($companySlug === null) {
            $companySlug = $ownerSlug;
            $ownerSlug = null;
        }

        $query = Company::where('slug', $companySlug);
        if ($ownerSlug !== null && $companySlug !== 'demo') {
            $query->whereHas('user', function ($q) use ($ownerSlug) {
                $q->where('slug', $ownerSlug);
            });
        }
        $company = $query->with('user')->first();

        if (! $company) {
            abort(404);
        }

        $previewToken = $request->get('preview_token');
        $validPreviewToken = $previewToken && $company->isValidPreviewToken($previewToken);

        $showSuspendedOverlay = $this->shouldShowSuspendedOverlay($request, $company);

        // Si la carta tiene activado "combinar todos los menús en una sola página",
        // y existen menús activos, renderizamos la vista combinada (tabs por menú).
        if ($company->combine_menus && $company->menus()->where('enabled', true)->exists()
            && ! $request->boolean('studio_preview') && ! $request->boolean('sales_demo')
        ) {
            if (! $showSuspendedOverlay) {
                $this->recordMenuView($company, $request);
            }

            $menus = $company->menus()
                ->where('enabled', true)
                ->orderBy('position')
                ->with(['sections' => function ($q) {
                    $q->orderBy('position');
                }, 'sections.items' => function ($q) {
                    $q->orderBy('position');
                }, 'sections.items.product.allergens'])
                ->get();

            $showWebnuBadge = $company->user
                ? app(UserPlanService::class)->shouldShowWebnuBadge($company->user)
                : false;

            return $this->maybeSuspendedResponse('themes.menus-combined', [
                'company' => $company,
                'menus' => $menus,
                'ownerSlug' => $ownerSlug ?: optional($company->user)->resolveSlug(),
                'showWebnuBadge' => $showWebnuBadge,
            ], $showSuspendedOverlay);
        }

        if ($companySlug === 'demo' && $request->filled('tpl')) {
            $allowed = array_keys(config('company_templates.templates', []));
            $tpl = $request->get('tpl');
            if (in_array($tpl, $allowed, true)) {
                $company->template = $tpl;
                $templateDefaults = config('company_templates.defaults.' . $tpl, []);
                if ($templateDefaults !== []) {
                    $company->theme_settings = $templateDefaults;
                }
            }
        }

        if (! $showSuspendedOverlay) {
            $this->recordMenuView($company, $request);
        }

        if ($company->menu_type == 1) {
            $company = $menuService->applyStudioPreview($company, request());
            $menuLocale = $menuService->resolveMenuLocale($request, $company);
            $sections = $menuService->hideVideosUnlessPlanAllows($menuService->sectionsForCompany($company, $menuLocale), $company);
            $viewName = $menuService->themeViewName($company);
            $menuLocaleService = app(\App\Services\MenuLocaleService::class);
            $dailyHighlights = $menuService->dailyHighlightsForCompany($company, $menuLocale);
            $showWebnuBadge = $company->user
                ? app(UserPlanService::class)->shouldShowWebnuBadge($company->user)
                : false;

            $favoritesEnabled = $company->menuFavoritesEnabled();
            $favoritesCatalog = $favoritesEnabled
                ? app(\App\Services\MenuFavoritesCatalog::class)->build($company, $sections, $menuLocale)
                : null;

            return $this->maybeSuspendedResponse($viewName, compact(
                'company',
                'sections',
                'menuLocale',
                'menuLocaleService',
                'dailyHighlights',
                'showWebnuBadge',
                'favoritesEnabled',
                'favoritesCatalog'
            ), $showSuspendedOverlay);
        }

        if ($company->menu_type != 2 || empty($company->menu_type_2_pdf)) {
            abort(404);
        }

        $showWebnuBadge = $company->user
            ? app(UserPlanService::class)->shouldShowWebnuBadge($company->user)
            : false;

        return $this->maybeSuspendedResponse('menu_pdf', compact('company', 'showWebnuBadge'), $showSuspendedOverlay);
    }

    /** @param  array<string, mixed>  $data */
    protected function maybeSuspendedResponse(string $view, array $data, bool $overlay)
    {
        $data = $this->withSuspendedOverlayFlag($data, $overlay);
        if ($overlay) {
            return $this->suspendedResponse($view, $data);
        }

        return view($view, $data);
    }

    protected function recordMenuView(Company $company, Request $request): void
    {
        if ($request->boolean('studio_preview') || $request->boolean('sales_demo')) {
            return;
        }

        Company::where('id', $company->id)->increment('menu_views');

        try {
            $fromQr = $request->boolean('qr')
                || $request->query('src') === 'qr'
                || $request->query('utm_medium') === 'qr';
            app(\App\Services\Platform\PlatformAnalyticsRecorder::class)
                ->recordMenuView((int) $company->id, $fromQr);
        } catch (\Throwable $e) {
            // no bloquear la carta pública
        }
    }

    /**
     * Hub público de un negocio: lista todas las cartas activas y todos los menús
     * activos del owner. Si solo hay 1 carta y 0 menús, redirige directo a la carta.
     */
    public function ownerHub($ownerSlug)
    {
        if ($redirect = app(PublicUrlRedirectService::class)->resolveFromRequest(request())) {
            return redirect($redirect, 301);
        }

        $user = \App\User::where('slug', $ownerSlug)->first();
        if (! $user) {
            abort(404);
        }

        $companies = $user->companies()
            ->orderBy('name')
            ->with(['menus' => function ($q) {
                $q->where('enabled', true)->orderBy('position');
            }])
            ->get();

        if ($user->isSuspended()) {
            $first = $companies->first();
            if ($first) {
                return redirect()->route('public.company', [
                    'companySlug' => $first->slug,
                ], 302);
            }

            abort(404);
        }

        $activeCompanies = $companies->where('enabled', true)->values();
        $menus = $activeCompanies->flatMap(function ($c) {
            return $c->menus->map(function ($m) use ($c) {
                $m->setRelation('company', $c);
                return $m;
            });
        })->values();

        if ($activeCompanies->isEmpty() && $menus->isEmpty()) {
            abort(404);
        }

        // 1 carta activa, 0 menús: el hub es ruido, redirigir a la carta.
        if ($activeCompanies->count() === 1 && $menus->isEmpty()) {
            return redirect()->route('public.company', [
                'companySlug' => $activeCompanies->first()->slug,
            ], 302);
        }

        // 0 cartas activas, 1 menú activo: redirigir directo al menú.
        if ($activeCompanies->isEmpty() && $menus->count() === 1) {
            $only = $menus->first();
            return redirect()->route('public.company.menu', [
                'companySlug' => $only->company->slug,
                'menuSlug' => $only->slug,
            ], 302);
        }

        // Empresa "marca" para heredar paleta/tipografía/logo en el hub.
        $brandCompany = $activeCompanies->first() ?: ($menus->first()->company ?? $companies->first());
        $showWebnuBadge = $brandCompany->user
            ? app(UserPlanService::class)->shouldShowWebnuBadge($brandCompany->user)
            : false;

        return view('themes.hub', [
            'user' => $user,
            'ownerSlug' => $ownerSlug,
            'companies' => $activeCompanies,
            'menus' => $menus,
            'brandCompany' => $brandCompany,
            'showWebnuBadge' => $showWebnuBadge,
        ]);
    }

    /**
     * Vista pública de un menú concreto del negocio.
     */
    public function seeMenuSimple($companySlug, $menuSlug)
    {
        if ($redirect = app(PublicUrlRedirectService::class)->resolveFromRequest(request())) {
            return redirect($redirect, 301);
        }

        $company = Company::where('slug', $companySlug)
            ->where('public_url_format', 'simple')
            ->with('user')
            ->first();

        if (! $company) {
            abort(404);
        }

        return $this->renderPublicMenu($company, $menuSlug, optional($company->user)->slug);
    }

    public function seeMenu($ownerSlug, $companySlug, $menuSlug)
    {
        if ($redirect = app(PublicUrlRedirectService::class)->resolveFromRequest(request())) {
            return redirect($redirect, 301);
        }

        $company = Company::where('slug', $companySlug)
            ->whereHas('user', function ($q) use ($ownerSlug) {
                $q->where('slug', $ownerSlug);
            })
            ->with('user')
            ->first();

        if (! $company) {
            abort(404);
        }

        return $this->renderPublicMenu($company, $menuSlug, $ownerSlug);
    }

    protected function renderPublicMenu(Company $company, string $menuSlug, ?string $ownerSlug)
    {
        $request = request();
        $showSuspendedOverlay = $this->shouldShowSuspendedOverlay($request, $company);

        $menuQuery = $company->menus()->where('slug', $menuSlug);
        if (! $showSuspendedOverlay) {
            $menuQuery->where('enabled', true);
        }

        $menu = $menuQuery
            ->with(['sections' => function ($q) {
                $q->orderBy('position');
            }, 'sections.items' => function ($q) {
                $q->orderBy('position');
            }, 'sections.items.product.allergens'])
            ->first();

        if (! $menu) {
            abort(404);
        }

        if (! $showSuspendedOverlay) {
            $this->recordMenuView($company, $request);
        }

        $showWebnuBadge = $company->user
            ? app(UserPlanService::class)->shouldShowWebnuBadge($company->user)
            : false;

        return $this->maybeSuspendedResponse('themes.menu', compact(
            'company',
            'menu',
            'ownerSlug',
            'showWebnuBadge'
        ), $showSuspendedOverlay);
    }

    public function te_llamamos(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to(url('/#contacto'))
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();

        try {
            Mail::send('emails.message', $data, function ($message) use ($data) {
                $message->from(PlatformSetting::mailFromAddress(), PlatformSetting::mailFromName())
                    ->to(PlatformSetting::contactLeadsEmail(), PlatformSetting::mailFromName())
                    ->replyTo($data['email'], $data['name'])
                    ->subject('Webnu - Te llamamos');
            });
        } catch (\Exception $e) {
            report($e);

            return redirect()
                ->to(url('/#contacto'))
                ->with('te-llamamos-failure', 'Se ha producido un error al enviar el mensaje');
        }

        return redirect()
            ->to(url('/#contacto'))
            ->with('te-llamamos-ok', 'El mensaje ha sido enviado correctamente. Te llamaremos en breve.');
    }

    public function suggestion(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:3000',
        ]);

        try {
            Mail::send('emails.suggestion', $data, function ($message) use ($data) {
                $message->from(PlatformSetting::mailFromAddress(), PlatformSetting::mailFromName())
                    ->to(PlatformSetting::contactSuggestionsEmail(), PlatformSetting::mailFromName())
                    ->replyTo($data['email'], $data['name'])
                    ->subject('Sugerencia para Webnu — ' . $data['name']);
            });
        } catch (\Exception $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se pudo enviar la sugerencia. Inténtalo de nuevo.'], 500);
            }

            return redirect()
                ->to(url('/#funciones'))
                ->with('suggestion-failure', 'No se pudo enviar la sugerencia. Inténtalo de nuevo.');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => '¡Gracias! Hemos recibido tu sugerencia.']);
        }

        return redirect()
            ->to(url('/#funciones'))
            ->with('suggestion-ok', '¡Gracias! Hemos recibido tu sugerencia.');
    }

    /**
     * Lista de espera de TVPik («Avísame cuando esté»). Guarda el email como lead `waitlist`
     * del núcleo (se ve en /panel/leads); el mismo email no se duplica. Con campo trampa y el
     * mismo captcha que «Tu carta en 1 minuto».
     */
    public function tvpikWaitlist(Request $request, HumanCheck $human, LeadCapture $leads)
    {
        $locale = (string) $request->input('locale', '');
        $locale = LandingLocale::isSupported($locale) ? $locale : LandingLocale::default();
        app()->setLocale($locale);

        $back = fn (string $state, string $message) => $request->expectsJson()
            ? response()->json(['message' => $message], $state === 'ok' ? 200 : 422)
            : redirect()->to(LandingLocale::homeUrl($locale) . '#tvpik')
                ->with('tvpik-waitlist', ['state' => $state, 'message' => $message]);

        // Un bot rellena el campo oculto: se le responde como a todos y no se guarda nada.
        if (trim((string) $request->input('company_website', '')) !== '') {
            return $back('ok', __('landing.tvpik.waitlist_ok'));
        }

        $email = trim((string) $request->input('email', ''));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            return $back('error', __('landing.tvpik.waitlist_invalid'));
        }

        if (! $human->passes($request)) {
            return $back('error', __('landing.tvpik.waitlist_captcha'));
        }

        try {
            $leads->capture([
                'form' => LeadForm::WAITLIST,
                'email' => $email,
                'message' => 'TVPik',
                'landing' => LandingLocale::homeUrl($locale) . '#tvpik',
                'referrer' => $request->headers->get('referer'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $request->expectsJson()
                ? response()->json(['message' => __('landing.tvpik.waitlist_error')], 500)
                : $back('error', __('landing.tvpik.waitlist_error'));
        }

        return $back('ok', __('landing.tvpik.waitlist_ok'));
    }

    /**
     * Horas libres para el formulario de reserva de la carta (vía SHOOW).
     * connected=false: el negocio no usa SHOOW o no responde, se pide la hora a mano.
     */
    /**
     * Página de reserva de mesa: /{companySlug}/reservar. La carta solo enlaza aquí
     * (pie de página); el restaurante también la puede compartir sola.
     */
    public function reservationPage(Request $request, MenuLocaleService $locales, string $companySlug)
    {
        $company = Company::where('slug', $companySlug)->with('user')->first();

        if (! $company || ! $company->reservation || $this->shouldShowSuspendedOverlay($request, $company)) {
            abort(404);
        }

        $menuLocale = $locales->resolveMenuLocale($request, $company);
        $menuUrl = count($locales->publicLocalesForCompany($company)) > 1
            ? $locales->menuUrl($company, $menuLocale)
            : $company->publicUrl();

        $showWebnuBadge = $company->user
            ? app(UserPlanService::class)->shouldShowWebnuBadge($company->user)
            : false;

        return response()
            ->view('themes.reservation', compact('company', 'menuLocale', 'menuUrl', 'showWebnuBadge'))
            ->header('Cache-Control', 'no-cache, private');
    }

    public function table_availability(Request $request, ShoowBookingClient $shoow)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'party_size' => 'nullable|integer|min:1|max:500',
        ]);

        $company = Company::query()->whereKey($data['company_id'])->where('reservation', true)->first();
        $availability = $company !== null
            ? $shoow->availability($company, $data['date'], isset($data['party_size']) ? (int) $data['party_size'] : null)
            : null;

        return response()->json($availability === null
            ? ['connected' => false, 'open' => true, 'times' => []]
            : ['connected' => true, ...$availability]);
    }

    public function table_reservation(Request $request, ShoowBookingClient $shoow)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'email' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'date' => 'required|date|after_or_equal:today',
            'hour' => 'nullable|string|max:20',
            'party_size' => 'required|integer|min:1|max:500',
            'notes' => 'nullable|string|max:1000',
            'locale' => 'nullable|string|max:10',
            // El comensal no quiere emails del restaurante con novedades u ofertas.
            'marketing_opt_out' => 'nullable|boolean',
            // Uno por formulario: si el comensal pulsa dos veces o reintenta, SHOOW no duplica la reserva.
            'form_id' => 'nullable|uuid',
        ]);

        $locales = app(\App\Services\MenuLocaleService::class);
        $locale = array_key_exists((string) ($data['locale'] ?? ''), config('menu_locales.supported', [])) ? $data['locale'] : 'es';
        $say = fn (string $key) => $locales->uiLabel('reservation_' . $key, $locale);

        // El negocio sale de la base, no del formulario: antes el email de destino
        // venía en un campo oculto y se podía cambiar para enviar correos a cualquiera.
        $company = Company::query()->whereKey($data['company_id'])->where('reservation', true)->first();

        if ($company === null) {
            return back()->with('table-reservation-failure', $say('unavailable'));
        }

        // Teléfono y email (si lo deja) con formato válido, con el aviso en el idioma de la carta.
        if (! self::validReservationPhone($data['phone'])) {
            return back()->withInput()->with('table-reservation-failure', $say('invalid_phone'));
        }

        if (filled($data['email'] ?? null) && Validator::make(['email' => $data['email']], ['email' => 'email:rfc,strict'])->fails()) {
            return back()->withInput()->with('table-reservation-failure', $say('invalid_email'));
        }

        // Conectado a SHOOW: la petición llega a su panel de reservas.
        if ($shoow->send($company, $data)) {
            $result = $shoow->result() ?? ['status' => 'pending', 'payment_url' => null];

            // Reserva automática en SHOOW: confirmada al momento, o a la espera de la señal.
            return match ($result['status']) {
                'confirmed' => back()->with('table-reservation-ok', $say('confirmed')),
                'awaiting_payment' => back()
                    ->with('table-reservation-ok', $say('awaiting_payment'))
                    ->with('table-reservation-pay', $result['payment_url']),
                default => back()->with('table-reservation-ok', $say('ok')),
            };
        }

        // Fuera de las reglas del restaurante (grupo, antelación): no se manda por email.
        if ($rejection = $shoow->rejection()) {
            $limits = $rejection['limits'];

            return back()->withInput()->with('table-reservation-failure', $locales->uiLabel('reservation_'.$rejection['reason'], $locale, [
                'max' => $limits['max_party'] ?? '',
                'hours' => $limits['min_notice_hours'] ?? '',
                'days' => $limits['max_days_ahead'] ?? '',
            ]));
        }

        if (blank($company->email)) {
            return back()->with('table-reservation-failure', $say('failure'));
        }

        try {
            // El aviso va al restaurante: en el idioma del dueño, no en el del comensal.
            $this->withLocale($company->user?->preferredLocale() ?? 'es', fn () => Mail::send('emails.table-reservation-message', [...$data, 'email' => $data['email'] ?? '', 'hour' => $data['hour'] ?? '', 'party_size' => $data['party_size'] ?? null, 'notes' => $data['notes'] ?? null, 'marketing_opt_out' => ! empty($data['marketing_opt_out']), 'company_email' => $company->email], function ($message) use ($data, $company) {
                $message->from(PlatformSetting::mailFromAddress(), PlatformSetting::mailFromName())
                    ->to($company->email)
                    ->subject(__('mail.subjects.table_reservation'));

                if (filled($data['email'] ?? null)) {
                    $message->replyTo($data['email'], $data['name']);
                }
            }));
        } catch (\Exception $e) {
            report($e);

            return back()->with('table-reservation-failure', $say('failure'));
        }

        return back()->with('table-reservation-ok', $say('ok_mail'));
    }

    /**
     * Teléfono de una reserva de mesa: solo cifras y los separadores habituales
     * (+, espacios, guiones, puntos, paréntesis), de 9 a 15 cifras. Un número
     * español sin prefijo debe empezar por 6, 7, 8 o 9.
     */
    private static function validReservationPhone(string $phone): bool
    {
        $phone = trim($phone);

        if (preg_match('/^[0-9+\s\-.()]+$/', $phone) !== 1) {
            return false;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return false;
        }

        $international = str_starts_with($phone, '+') || str_starts_with($digits, '00');

        return $international || strlen($digits) !== 9 || preg_match('/^[6-9]/', $digits) === 1;
    }
}
