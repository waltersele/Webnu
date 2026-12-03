<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ForceUtf8Charset::class,
        ],

        'api' => [
            'throttle:60,1',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'selected.company' => \App\Http\Middleware\EnsureSelectedCompany::class,
        'digital.signage' => \App\Http\Middleware\VerifyDigitalSignageApp::class,
        'pre_alta.ingest' => \App\Http\Middleware\VerifyPreAltaIngestKey::class,
        'content_connector.signature' => \App\Http\Middleware\VerifyContentConnectorSignature::class,
        'super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
        'subscribed' => \App\Http\Middleware\EnsureSubscribed::class,
        'onboarding.complete' => \App\Http\Middleware\EnsureOnboardingComplete::class,
        'sales.rep' => \App\Http\Middleware\EnsureSalesRep::class,
        'sales.guest' => \App\Http\Middleware\RedirectSalesGuest::class,
        'redirect.sales.from.admin' => \App\Http\Middleware\RedirectSalesRepFromAdmin::class,
        'noindex' => \App\Http\Middleware\NoIndexResponse::class,
        'account.locale' => \App\Http\Middleware\SetAccountLocale::class,
        'not.suspended' => \App\Http\Middleware\EnsureNotSuspended::class,
    ];
}
