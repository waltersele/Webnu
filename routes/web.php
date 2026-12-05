<?php

use Illuminate\Support\Facades\Route;

// La antigua «Configuración» de Webnu en el panel: ahora todo está en Ajustes del núcleo.
Route::get('panel/configuracion', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/ajustes')->defaults('status', 301);
// Precios: catálogo del núcleo (Planes, Cupones, Promociones).
Route::get('panel/precios-stripe', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/plans')->defaults('status', 301);

Route::get('/', 'PagesController@index')->name('home');
// Portada en otros idiomas (/en, /fr, /de, /it, /ca). El español vive en «/».
Route::get('{landingLocale}', 'PagesController@localizedHome')
    ->where('landingLocale', implode('|', \App\Support\LandingLocale::prefixed()))
    ->name('home.locale');
Route::get('es', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/')->defaults('status', 301);
Route::get('/up', function () {
    return response('ok', 200, ['Content-Type' => 'text/plain']);
});
Route::get('robots.txt', 'RobotsController')->name('robots');
Route::get('sitemap.xml', 'SitemapController')->name('sitemap');
Route::get('legal/privacidad', 'LegalController@privacy')->name('legal.privacy');
Route::get('legal/terminos', 'LegalController@terms')->name('legal.terms');
Route::get('/landing-preview', 'PagesController@landingPreview')->name('landing.preview');
// El checkout antiguo de /welcome está desactivado (410): se contrata en Ajustes → Plan (Stripe Checkout).
Route::get('/welcome', fn () => auth()->check()
    ? redirect()->to(route('admin.settings') . '#plan')
    : redirect()->route('register'))->name('welcome');
Route::post('/pay_product', 'PaymentController@pay_product')->name('pay_product');
Route::post('/process_subscription', 'PaymentController@process_subscription')->name('process_subscription');
Route::get('/api/tvpik/pricing/quote', 'TvpikPricingController@quote')->name('tvpik.pricing.quote');
Route::post('/te_llamamos', 'PagesController@te_llamamos')->middleware('throttle:10,1')->name('te_llamamos');
Route::post('/sugerencia', 'PagesController@suggestion')->middleware('throttle:10,1')->name('suggestion');
Route::post('/tvpik/avisame', 'PagesController@tvpikWaitlist')->middleware('throttle:10,1')->name('tvpik.waitlist');
Route::post('/table_reservation', 'PagesController@table_reservation')->middleware('throttle:10,1')->name('table_reservation');
Route::get('/table_reservation/availability', 'PagesController@table_availability')->middleware('throttle:60,1')->name('table_reservation.availability');

// Proxy Plausible (same-origin) — antes de catch-alls de slug
Route::get('stats/js/script.js', 'PlausibleProxyController@script')->name('stats.plausible.script');
Route::match(['get', 'post'], 'stats/api/event', 'PlausibleProxyController@event')->name('stats.plausible.event');
Route::post('analytics/beacon', 'AnalyticsBeaconController@store')
    ->middleware('throttle:120,1')
    ->name('analytics.beacon');

// Webhook de Stripe: el del núcleo, POST /api/v1/billing/webhook (Cashier ya no recibe eventos).

Route::get('pre-alta/{slug}', 'PreAltaPreviewController@show')->name('pre-alta.preview')->middleware('noindex');
Route::get('pre-alta/media/{id}', 'PreAltaPreviewController@media')->name('pre-alta.media')->where('id', '[0-9]+')->middleware('noindex');

Route::get('activar/{token}', 'PreAltaClaimController@show')->name('pre-alta.claim.show')->where('token', '[a-fA-F0-9]{64}')->middleware('noindex');
Route::post('activar/{token}', 'PreAltaClaimController@store')->name('pre-alta.claim.store')->where('token', '[a-fA-F0-9]{64}')->middleware('noindex');

// OAuth outbound TVPik → Webnu (workspace TVPik inicia la conexión)
Route::get('integrations/tvpik/connect', 'Integrations\TvpikConnectController@show')
    ->name('integrations.tvpik.connect')
    ->middleware('noindex');
Route::post('integrations/tvpik/connect', 'Integrations\TvpikConnectController@login')
    ->middleware(['throttle:10,1', 'noindex'])
    ->name('integrations.tvpik.login');

// Menú en carta con URL simple: /carta/{company}/menu/{menu}
Route::get('carta/{companySlug}/menu/{menuSlug}', function ($companySlug, $menuSlug) {
    $qs = request()->getQueryString();
    $to = route('public.company.menu', ['companySlug' => $companySlug, 'menuSlug' => $menuSlug]);

    return redirect($to . ($qs ? '?' . $qs : ''), 301);
})
    ->where('companySlug', '[a-z0-9][a-z0-9-]*')
    ->where('menuSlug', '[a-z0-9][a-z0-9-]*')
    ->name('public.menu.simple');

// Menú público concreto: /carta/{owner}/{company}/menu/{menu}
Route::get('carta/{ownerSlug}/{companySlug}/menu/{menuSlug}', function ($ownerSlug, $companySlug, $menuSlug) {
    $qs = request()->getQueryString();
    $to = route('public.company.menu', ['companySlug' => $companySlug, 'menuSlug' => $menuSlug]);

    return redirect($to . ($qs ? '?' . $qs : ''), 301);
})
    ->where('ownerSlug', '[a-z0-9][a-z0-9-]*')
    ->where('companySlug', '[a-z0-9][a-z0-9-]*')
    ->where('menuSlug', '[a-z0-9][a-z0-9-]*')
    ->name('public.menu');

// URL pública canónica: /carta/{owner}/{company}
Route::get('carta/{ownerSlug}/{companySlug}', function ($ownerSlug, $companySlug) {
    $qs = request()->getQueryString();
    $to = route('public.company', ['companySlug' => $companySlug]);

    return redirect($to . ($qs ? '?' . $qs : ''), 301);
})
    ->where('ownerSlug', '[a-z0-9][a-z0-9-]*')
    ->where('companySlug', '[a-z0-9][a-z0-9-]*')
    ->name('see_menu');

// /carta/{slug} (un solo segmento) — discriminamos:
//   - Si es un User slug -> hub del negocio (lista cartas y menús).
//   - Si es una Company slug -> redirect 301 al formato canónico.
//   - 'demo' (o variantes) -> controlador legacy.
Route::get('carta/{slug}', function ($slug) {
    $redirectTarget = app(\App\Services\PublicUrlRedirectService::class)->resolveFromRequest(request());
    if ($redirectTarget) {
        return redirect($redirectTarget, 301);
    }

    if ($slug === 'demo' || strpos($slug, 'demo') === 0) {
        return app(\App\Http\Controllers\PagesController::class)
            ->see_menu(app(\App\Services\MenuService::class), request(), null, $slug);
    }

    $user = \App\User::where('slug', $slug)->first();
    if ($user) {
        $qs = request()->getQueryString();
        $to = route('public.owner.hub', ['ownerSlug' => $slug]);

        return redirect($to . ($qs ? '?' . $qs : ''), 301);
    }

    $company = \App\Company::where('slug', $slug)->with('user')->first();
    if ($company) {
        $qs = request()->getQueryString();
        $to = route('public.company', ['companySlug' => $company->slug]);

        return redirect($to . ($qs ? '?' . $qs : ''), 301);
    }

    abort(404);
})->where('slug', '[a-z0-9][a-z0-9-]*')->name('public.hub');

Route::get('account/suspended', function () {
    return view('auth.account-suspended');
})->name('account.suspended')->middleware(['noindex', 'account.locale']);

Route::get('tv/{companySlug}/sync.json', 'TvMenuController@sync')->name('tv.sync');
Route::get('tv/{companySlug}', 'TvMenuController@show')->name('tv.show');
Route::get('tv/{companySlug}/{layout}', 'TvMenuController@show')->name('tv.show.layout');

// El middleware 2FA del núcleo, fuera del panel, puede mandar a /admin/two-factor[/challenge]
// (núcleo < 0.25). Las páginas reales están en el panel (/panel).
Route::redirect('admin/two-factor/challenge', '/panel/two-factor/challenge')->name('webnu.two-factor.challenge.redirect');
Route::redirect('admin/two-factor', '/panel/two-factor')->name('webnu.two-factor.redirect');

// saas.2fa: un superadmin con 2FA tiene que haber dado el código en esta sesión (no afecta a los demás usuarios).
Route::group(['prefix' => 'admin', 'namespace' => 'Admin', 'middleware' => ['auth', 'saas.2fa', 'not.suspended', 'subscribed', 'redirect.sales.from.admin', 'noindex']], function () {
    Route::get('check-public-path', 'PublicPathController@check')->name('admin.check-public-path');

    Route::get('onboarding', 'OnboardingController@show')->name('admin.onboarding');
    Route::post('onboarding', 'OnboardingController@update')->name('admin.onboarding.update');
    Route::post('onboarding/skip', 'OnboardingController@skip')->name('admin.onboarding.skip');

    Route::get('settings', 'AccountSettingsController@index')->name('admin.settings');
    Route::put('settings/profile', 'AccountSettingsController@updateProfile')->name('admin.settings.profile');
    Route::put('settings/billing-info', 'AccountSettingsController@updateBillingInfo')->name('admin.settings.billing-info');
    Route::put('settings/marketing', 'AccountSettingsController@updateMarketing')->name('admin.settings.marketing');
    Route::delete('settings/account', 'AccountSettingsController@destroyAccount')
        ->name('admin.settings.account')
        ->middleware('throttle:5,1');
    Route::post('billing/portal', 'BillingController@portal')->name('admin.billing.portal');
    Route::post('billing/checkout', 'BillingController@checkout')->name('admin.billing.checkout')->middleware('throttle:10,1');

    Route::get('billing', 'BillingController@index')->name('admin.billing');

    // Panel único: las páginas de Plataforma viven en /panel (Filament del núcleo). Aquí quedan
    // redirecciones y los endpoints POST/PUT/DELETE que aún usan formularios y tests.
    Route::group(['prefix' => 'platform', 'middleware' => ['super.admin']], function () {
        Route::get('/', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel')->defaults('status', 302)->name('admin.platform.dashboard');
        Route::get('analytics', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/analitica')->defaults('status', 302)->name('admin.platform.analytics');
        Route::get('settings', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/ajustes')->defaults('status', 302)->name('admin.platform.settings');
        Route::put('settings', 'PlatformSettingsController@update')->name('admin.platform.settings.update');
        Route::match(['post', 'put'], 'settings/test-gemini', 'PlatformSettingsController@testGemini')->name('admin.platform.settings.test-gemini');
        Route::match(['post', 'put'], 'settings/test-mail', 'PlatformSettingsController@testMail')->name('admin.platform.settings.test-mail');
        Route::match(['post', 'put'], 'settings/test-stripe', 'PlatformSettingsController@testStripe')->name('admin.platform.settings.test-stripe');
        Route::post('settings/brand/{key}', 'PlatformSettingsController@uploadBrandAsset')
            ->name('admin.platform.settings.brand.upload')
            ->where('key', 'logo|isotipo|favicon|og')
            ->middleware('throttle:30,1');
        Route::delete('settings/brand/{key}', 'PlatformSettingsController@deleteBrandAsset')
            ->name('admin.platform.settings.brand.delete')
            ->where('key', 'logo|isotipo|favicon|og')
            ->middleware('throttle:30,1');
        Route::get('billing', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/plans')->defaults('status', 302)->name('admin.platform.billing.index');
        Route::get('users', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/users')->defaults('status', 302)->name('admin.platform.users.index');
        Route::get('users/{user}', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/users/{user}/edit')->defaults('status', 302)->name('admin.platform.users.show')->where('user', '[0-9]+');
        Route::post('users/{user}/grant-super-admin', 'PlatformUsersController@grantSuperAdmin')
            ->name('admin.platform.users.grant-super-admin')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/cancel-subscription', 'PlatformUsersController@cancelSubscription')
            ->name('admin.platform.users.cancel-subscription')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/resume-subscription', 'PlatformUsersController@resumeSubscription')
            ->name('admin.platform.users.resume-subscription')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::put('users/{user}/billing', 'PlatformUsersController@updateBilling')
            ->name('admin.platform.users.update-billing')
            ->middleware('throttle:20,1')
            ->where('user', '[0-9]+');
        Route::get('comercial', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/comercial')->defaults('status', 302)->name('admin.platform.sales.index');
        Route::put('comercial', 'PlatformSalesController@update')->name('admin.platform.sales.update');
        Route::get('comercial/export', 'PlatformSalesController@export')->name('admin.platform.sales.export');
        Route::post('comercial/comerciales', 'PlatformSalesController@storeRep')->name('admin.platform.sales.reps.store')->middleware('throttle:20,1');
        Route::post('comercial/comerciales/{user}/reenviar-acceso', 'PlatformSalesController@resendRepAccess')->name('admin.platform.sales.reps.resend-access')->middleware('throttle:20,1');
        Route::post('users/{user}/grant-sales-rep', 'PlatformSalesController@grantSalesRep')
            ->name('admin.platform.users.grant-sales-rep')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/revoke-sales-rep', 'PlatformSalesController@revokeSalesRep')
            ->name('admin.platform.users.revoke-sales-rep')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/impersonate', 'PlatformUsersController@impersonate')
            ->name('admin.platform.users.impersonate')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/suspend', 'PlatformUsersController@suspend')
            ->name('admin.platform.users.suspend')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::post('users/{user}/unsuspend', 'PlatformUsersController@unsuspend')
            ->name('admin.platform.users.unsuspend')
            ->middleware('throttle:30,1')
            ->where('user', '[0-9]+');
        Route::delete('users/{user}', 'PlatformUsersController@destroy')
            ->name('admin.platform.users.destroy')
            ->middleware('throttle:10,1')
            ->where('user', '[0-9]+');
        Route::patch('users/{user}/companies/{platformCompany}/toggle-enabled', 'PlatformUsersController@toggleCompanyEnabled')
            ->name('admin.platform.users.companies.toggle-enabled')
            ->middleware('throttle:60,1')
            ->where(['user' => '[0-9]+', 'platformCompany' => '[0-9]+']);

        Route::get('blog/categories', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog-categorias')->defaults('status', 302)->name('admin.platform.blog.categories.index');
        Route::get('blog/categories/create', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog-categorias')->defaults('status', 302)->name('admin.platform.blog.categories.create');
        Route::post('blog/categories', 'PlatformBlogCategoryController@store')->name('admin.platform.blog.categories.store');
        Route::get('blog/categories/{category}/edit', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog-categorias')->defaults('status', 302)->name('admin.platform.blog.categories.edit');
        Route::put('blog/categories/{category}', 'PlatformBlogCategoryController@update')->name('admin.platform.blog.categories.update');
        Route::delete('blog/categories/{category}', 'PlatformBlogCategoryController@destroy')->name('admin.platform.blog.categories.destroy');

        Route::get('blog/create', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog/create')->defaults('status', 302)->name('admin.platform.blog.create');
        Route::post('blog', 'PlatformBlogController@store')->name('admin.platform.blog.store');
        Route::get('blog/{post}/preview/{locale}', 'PlatformBlogController@preview')->name('admin.platform.blog.preview');
        Route::get('blog', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog')->defaults('status', 302)->name('admin.platform.blog.index');
        Route::get('blog/{post}/edit', '\\Illuminate\\Routing\\RedirectController')->defaults('destination', '/panel/blog/{post}/edit')->defaults('status', 302)->name('admin.platform.blog.edit');
        Route::put('blog/{post}', 'PlatformBlogController@update')->name('admin.platform.blog.update');
        Route::delete('blog/{post}', 'PlatformBlogController@destroy')->name('admin.platform.blog.destroy');
        Route::post('blog/{post}/publish', 'PlatformBlogController@publish')->name('admin.platform.blog.publish');
        Route::post('blog/{post}/draft', 'PlatformBlogController@draft')->name('admin.platform.blog.draft');
    });
});

Route::post('admin/stop-impersonating', 'Admin\\PlatformUsersController@stopImpersonating')
    ->name('admin.platform.users.stop-impersonating')
    ->middleware(['auth', 'noindex']);

// Conectar con SHOOW en un clic (ida y vuelta; SHOOW enlaza aquí desde su perfil).
Route::group(['prefix' => 'integraciones/shoow', 'namespace' => 'Admin', 'middleware' => ['auth', 'saas.2fa', 'not.suspended', 'subscribed', 'noindex']], function () {
    Route::get('start', 'ShoowConnectController@start')->middleware('throttle:20,1')->name('admin.shoow.start');
    Route::get('callback', 'ShoowConnectController@callback')->middleware('throttle:20,1')->name('admin.shoow.callback');
});

Route::group(['prefix' => 'admin', 'namespace' => 'Admin', 'middleware' => ['auth', 'saas.2fa', 'not.suspended', 'subscribed', 'onboarding.complete', 'selected.company', 'noindex']], function () {
    Route::get('/', 'AdminController@index')->name('admin.dashboard');
    Route::post('profile-wizard/dismiss', 'ProfileWizardController@dismiss')->name('admin.profile-wizard.dismiss');
    Route::get('companies', 'CompaniesController@index')->name('admin.companies.index');
    Route::post('companies', 'CompaniesController@store')->name('admin.companies.store');
    Route::get('companies/{company}', 'CompaniesController@edit')->name('admin.companies.edit');
    Route::put('companies/{company}', 'CompaniesController@update')->name('admin.companies.update');
    Route::put('companies/{company}/daily-highlights', 'CompaniesController@updateDailyHighlights')->name('admin.companies.daily-highlights');
    Route::get('companies/{company}/languages', 'TranslationController@edit')->name('admin.companies.languages');
    Route::put('companies/{company}/languages', 'TranslationController@updateLocales')->name('admin.companies.languages.update');
    Route::post('companies/{company}/languages/translate', 'TranslationController@generate')->name('admin.companies.languages.translate');
    Route::put('companies/{company}/languages/sections/{section}', 'TranslationController@updateSection')->name('admin.companies.languages.section');
    Route::put('companies/{company}/languages/products/{product}', 'TranslationController@updateProduct')->name('admin.companies.languages.product');
    Route::delete('companies', 'CompaniesController@delete')->name('admin.companies.delete');
    Route::patch('companies/{company}/toggle-enabled', 'CompaniesController@toggleEnabled')->name('admin.companies.toggle-enabled');
    Route::post('companies/{company}/logo', 'CompaniesController@storelogo')->name('admin.companies.storelogo');
    Route::delete('companies/{company}/deletelogo', 'CompaniesController@deletelogo')->name('admin.companies.deletelogo');
    Route::post('companies/{company}/header', 'CompaniesController@storeheader')->name('admin.companies.storeheader');
    Route::patch('companies/{company}/header-crop', 'CompaniesController@updateHeaderCrop')->name('admin.companies.updateheadercrop');
    Route::delete('companies/{company}/deleteheader', 'CompaniesController@deleteheader')->name('admin.companies.deleteheader');
    Route::post('companies/changecompany', 'CompaniesController@changecompany')->name('admin.companies.changecompany');

    Route::get('sections', 'SectionsController@index')->name('admin.sections.index');
    Route::post('sections/primer-plato/cerrar', 'SectionsController@dismissFirstDish')->name('admin.sections.first-dish.dismiss');
    Route::get('sections/create', 'SectionsController@create')->name('admin.sections.create');
    Route::post('sections', 'SectionsController@store')->name('admin.sections.store');
    Route::put('sections', 'SectionsController@update')->name('admin.sections.update');
    Route::delete('sections', 'SectionsController@delete')->name('admin.sections.delete');
    Route::put('products/order_section', 'SectionsController@order_section')->name('admin.sections.order_section');
    Route::put('sections/update_menu_type', 'SectionsController@update_menu_type')->name('admin.sections.updatemenutype');
    Route::put('sections/update_pdf_menu', 'SectionsController@update_pdf_menu')->name('admin.sections.updatepdfmenu');
    Route::get('qrgenerator/{company}', 'QrController@qrgenerator')->name('admin.qrgenerator');
    Route::get('qrgenerator/{company}/print', 'QrController@print')->name('admin.qr.print');
    Route::post('qrgenerator/{company}/email', 'QrController@email')->name('admin.qr.email');
    // QR del hub público del owner
    Route::get('qrgenerator-hub', 'QrController@hubQrgenerator')->name('admin.qr.hub.generator');
    Route::get('qrgenerator-hub/print', 'QrController@hubPrint')->name('admin.qr.hub.print');
    Route::post('qrgenerator-hub/email', 'QrController@hubEmail')->name('admin.qr.hub.email');
    Route::get('menu-print/{company}', 'MenuPrintController@printPdf')->name('admin.menu-print');
    Route::get('menu-allergens/{company}', 'MenuPrintController@allergensPdf')->name('admin.menu-allergens');

    Route::redirect('integrations', '/admin/tvpik', 301)->name('admin.integrations.index');
    Route::redirect('signage', '/admin/tvpik', 301)->name('admin.signage.index');
    Route::post('signage/token', 'SignageIntegrationController@regenerateToken')->name('admin.signage.regenerate');
    Route::post('integrations/token', 'SignageIntegrationController@regenerateToken')->name('admin.integrations.regenerate');

    Route::get('tvpik', 'TvpikController@index')->name('admin.tvpik.index');
    Route::get('tvpik/screens.json', 'TvpikController@screensJson')->name('admin.tvpik.screens-json');
    Route::post('tvpik/screens', 'TvpikController@storeScreen')->name('admin.tvpik.screens.store');
    Route::post('tvpik/screens/pair', 'TvpikController@pairScreen')->name('admin.tvpik.screens.pair');
    Route::delete('tvpik/screens', 'TvpikController@destroyScreen')->name('admin.tvpik.screens.destroy');
    Route::post('tvpik/connect', 'TvpikController@connect')->name('admin.tvpik.connect');
    Route::post('tvpik/disconnect', 'TvpikController@disconnect')->name('admin.tvpik.disconnect');
    Route::post('tvpik/publish', 'TvpikController@publish')->name('admin.tvpik.publish');
    Route::post('tvpik/publish-all', 'TvpikController@publishAll')->name('admin.tvpik.publish-all');
    Route::get('tvpik/preview', 'TvpikController@preview')->name('admin.tvpik.preview');
    Route::get('tvpik/player', 'TvpikController@player')->name('admin.tvpik.player');

    // Borradores del asistente (MCP): se aplican solo al aceptarlos.
    Route::get('propuestas', 'ProposalsController@index')->name('admin.proposals.index');
    Route::post('propuestas/aceptar-todas', 'ProposalsController@approveAll')->name('admin.proposals.approve-all');
    Route::post('propuestas/{proposal}/aceptar', 'ProposalsController@approve')->name('admin.proposals.approve');
    Route::post('propuestas/{proposal}/descartar', 'ProposalsController@reject')->name('admin.proposals.reject');
    Route::get('asistente-ia', [\App\Http\Controllers\AiAssistantController::class, 'admin'])->name('admin.ai-assistant');
    Route::put('asistente-ia/modo', [\App\Http\Controllers\AiAssistantController::class, 'updateMode'])->name('admin.ai-assistant.mode');
    Route::post('asistente-ia/aviso', [\App\Http\Controllers\AiAssistantController::class, 'dismissBanner'])->name('admin.ai-assistant.dismiss');
    Route::get('menus', 'MenusController@index')->name('admin.menus.index');
    Route::post('menus', 'MenusController@store')->name('admin.menus.store');
    Route::post('menus/combine', 'MenusController@updateCombine')->name('admin.menus.combine');
    Route::get('menus/{menu}/edit', 'MenusController@edit')->name('admin.menus.edit');
    Route::put('menus/{menu}', 'MenusController@update')->name('admin.menus.update');
    Route::delete('menus/{menu}', 'MenusController@destroy')->name('admin.menus.destroy');
    Route::post('menus/reorder', 'MenusController@reorder')->name('admin.menus.reorder');
    Route::post('menus/{menu}/items/upload-image', 'MenusController@uploadItemImage')->name('admin.menus.items.upload_image');

    // QR del menú individual
    Route::get('menus/{menu}/qr', 'QrController@menuQrgenerator')->name('admin.qr.menu.generator');
    Route::get('menus/{menu}/qr/print', 'QrController@menuPrint')->name('admin.qr.menu.print');
    Route::post('menus/{menu}/qr/email', 'QrController@menuEmail')->name('admin.qr.menu.email');

    Route::get('products', 'ProductsController@index')->name('admin.products.index');
    Route::get('products/{product}/edit', 'ProductsController@edit')->name('admin.products.edit');
    Route::post('products', 'ProductsController@store')->name('admin.products.store');
    Route::put('products', 'ProductsController@update')->name('admin.products.update');
    Route::delete('products', 'ProductsController@delete')->name('admin.products.delete');
    Route::delete('products/delete_image_product/{product}', 'ProductsController@delete_image_product')->name('admin.products.delete_image_product');
    Route::delete('products/delete_video_product/{product}', 'ProductsController@delete_video_product')->name('admin.products.delete_video_product');
    Route::post('products/{product}/upload-image', 'ProductsController@uploadImageInline')->name('admin.products.upload_image');
    Route::post('products/{product}/upload-video', 'ProductsController@uploadVideoInline')->name('admin.products.upload_video');
    Route::put('products/order_product', 'ProductsController@order_product')->name('admin.products.order_product');
    Route::patch('products/{product}/enabled', 'ProductsController@toggle_enabled')->name('admin.products.toggle_enabled');

    Route::get('menu-scan', 'MenuScanController@create')->name('admin.menu-scan.create');
    Route::post('menu-scan', 'MenuScanController@store')->name('admin.menu-scan.store');
    Route::get('menu-scan/{job}', 'MenuScanController@show')->name('admin.menu-scan.show');
    Route::put('menu-scan/{job}', 'MenuScanController@update')->name('admin.menu-scan.update');
    Route::post('menu-scan/{job}/import', 'MenuScanController@import')->name('admin.menu-scan.import');
    Route::delete('menu-scan/{job}', 'MenuScanController@destroy')->name('admin.menu-scan.destroy');
});

Route::group(['prefix' => 'comercial', 'namespace' => 'Sales', 'middleware' => ['noindex']], function () {
    Route::get('login', 'LoginController@showLoginForm')->name('sales.login');
    Route::post('login', 'LoginController@login')->middleware('throttle:10,1');
    Route::post('logout', 'LoginController@logout')->name('sales.logout')->middleware('auth');

    Route::group(['middleware' => ['auth', 'saas.2fa', 'not.suspended', 'sales.rep']], function () {
        Route::get('/', 'DashboardController@index')->name('sales.dashboard');
        Route::post('visitas', 'VisitController@store')->name('sales.visit.store');
        Route::get('visitas/{company}', 'VisitController@show')->name('sales.visit.show')->where('company', '[0-9]+');
        Route::get('visitas/{company}/carta', 'VisitController@carta')->name('sales.visit.carta')->where('company', '[0-9]+');
        Route::get('visitas/{company}/presentar', 'VisitDesignController@show')->name('sales.visit.present')->where('company', '[0-9]+');
        Route::put('visitas/{company}/diseno', 'VisitDesignController@update')->name('sales.visit.design.update')->where('company', '[0-9]+');

        Route::get('visitas/{company}/menu-scan', 'MenuScanController@create')->name('sales.menu-scan.create')->where('company', '[0-9]+');
        Route::post('visitas/{company}/menu-scan', 'MenuScanController@store')->name('sales.menu-scan.store')->where('company', '[0-9]+');
        Route::get('visitas/{company}/menu-scan/{job}', 'MenuScanController@show')->name('sales.menu-scan.show')->where(['company' => '[0-9]+', 'job' => '[0-9]+']);
        Route::put('visitas/{company}/menu-scan/{job}', 'MenuScanController@update')->name('sales.menu-scan.update')->where(['company' => '[0-9]+', 'job' => '[0-9]+']);
        Route::post('visitas/{company}/menu-scan/{job}/import', 'MenuScanController@import')->name('sales.menu-scan.import')->where(['company' => '[0-9]+', 'job' => '[0-9]+']);

        Route::get('visitas/{company}/demo-productos', 'DemoProductsController@index')->name('sales.demo-products.index')->where('company', '[0-9]+');
        Route::post('visitas/{company}/demo-productos/{product}', 'DemoProductsController@update')->name('sales.demo-products.update')->where(['company' => '[0-9]+', 'product' => '[0-9]+']);

        Route::get('visitas/{company}/cerrar', 'HandoffController@show')->name('sales.handoff.show')->where('company', '[0-9]+');
        Route::post('visitas/{company}/cerrar', 'HandoffController@store')->name('sales.handoff.store')->middleware('throttle:10,1')->where('company', '[0-9]+');
    });
});

Route::group(['middleware' => ['noindex', 'account.locale']], function () {
    Route::get('login', 'Auth\LoginController@showLoginForm')->name('login');
    Route::post('login', 'Auth\LoginController@login');
    Route::get('auth/google', 'Auth\GoogleAuthController@redirect')->name('auth.google.redirect');
    Route::get('auth/google/callback', 'Auth\GoogleAuthController@callback')->name('auth.google.callback');
    Route::post('logout', 'Auth\LoginController@logout')->name('logout');
    Route::get('register', 'Auth\RegisterController@index')->name('register');
    Route::post('register', 'Auth\RegisterController@register');

    Route::get('password/request', 'Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
    Route::post('password/email', 'Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
    Route::get('password/reset/{token}', 'Auth\ResetPasswordController@showResetForm')->name('password.reset');
    Route::post('password/reset', 'Auth\ResetPasswordController@reset')->name('password.update');
});

Route::get('blog', 'BlogController@hub')->name('blog.hub');
$blogLocalePattern = implode('|', array_keys(config('blog.locales', ['es' => [], 'en' => [], 'fr' => []])));
Route::get('{locale}/blog', 'BlogController@index')
    ->where('locale', $blogLocalePattern)
    ->name('blog.index');
Route::get('{locale}/blog/categoria/{categorySlug}', 'BlogController@category')
    ->where('locale', $blogLocalePattern)
    ->where('categorySlug', '[a-z0-9][a-z0-9-]*')
    ->name('blog.category');
Route::get('{locale}/blog/{slug}', 'BlogController@show')
    ->where('locale', $blogLocalePattern)
    ->where('slug', '[a-z0-9][a-z0-9-]*')
    ->name('blog.show');

// Generador de carta de alérgenos (URL dueña de «carta/tabla/plantilla de alérgenos»).
Route::get('carta-alergenos', 'AllergenMenuController@show')->name('carta-alergenos.show');
// Página del asistente de IA, una dirección por idioma de la web.
foreach (\App\Http\Controllers\AiAssistantController::LOCALE_PATHS as $aiLocale => $aiPath) {
    Route::get(ltrim($aiPath, '/'), 'AiAssistantController@show')
        ->defaults('locale', $aiLocale)
        ->name(\App\Http\Controllers\AiAssistantController::routeName($aiLocale));
}
Route::post('carta-alergenos/crear', 'AllergenMenuController@create')->name('carta-alergenos.create')->middleware('throttle:10,1');
Route::get('carta-alergenos/pdf/{registration}', 'AllergenMenuController@pdf')->name('carta-alergenos.pdf')->where('registration', '[0-9]+')->middleware(['signed', 'noindex']);

// Landings por búsqueda (config/seo_landings.php). Antes que las rutas /{companySlug}.
foreach (array_keys(config('seo_landings', [])) as $seoLandingSlug) {
    Route::get($seoLandingSlug, 'SeoLandingController@show')
        ->defaults('slug', $seoLandingSlug)
        ->name('seo.landing.' . $seoLandingSlug);
}

// «Tu carta en 1 minuto»: buscar el restaurante en Google Business y montar su carta (pre-alta).
Route::get('tu-carta-gratis', 'CartaExpressController@show')->name('carta-express');
Route::post('tu-carta-gratis/buscar', 'CartaExpressController@search')->middleware('throttle:carta-express-search')->name('carta-express.search');
Route::post('tu-carta-gratis/crear', 'CartaExpressController@build')->middleware('throttle:carta-express-build')->name('carta-express.build');
Route::post('tu-carta-gratis/foto', 'CartaExpressController@upload')->middleware('throttle:carta-express-build')->name('carta-express.upload');

// Hub público del owner: /@{ownerSlug}
Route::get('@{ownerSlug}', 'PagesController@ownerHub')
    ->where('ownerSlug', '[a-z0-9][a-z0-9-]*')
    ->name('public.owner.hub');

// Nueva URL pública canónica: /{companySlug}/{menuSlug}
// Página de reserva de mesa (la carta solo la enlaza desde el pie).
Route::get('{companySlug}/reservar', 'PagesController@reservationPage')
    ->where('companySlug', '(?!oauth\b)[a-z0-9][a-z0-9-]*')
    ->name('public.company.reservation');

Route::get('{companySlug}/{menuSlug}', 'PagesController@publicCompanyMenu')
    // /oauth/* es del conector de Claude (OAuth del núcleo), no una carta.
    ->where('companySlug', '(?!oauth\b)[a-z0-9][a-z0-9-]*')
    ->where('menuSlug', '[a-z0-9][a-z0-9-]*')
    ->name('public.company.menu');

// Nueva URL pública canónica: /{companySlug}
Route::get('{companySlug}', 'PagesController@publicCompanyHub')
    ->where('companySlug', '(?!oauth\b)[a-z0-9][a-z0-9-]*')
    ->name('public.company');
