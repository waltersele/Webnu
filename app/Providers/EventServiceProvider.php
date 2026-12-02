<?php

namespace App\Providers;

use App\Listeners\SendWelcomeEmail;
use App\Listeners\StripeWebhookSubscriptionListener;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    /** Eventos de cobro del núcleo (saas-core billing). */
    protected $subscribe = [
        StripeWebhookSubscriptionListener::class,
    ];

    protected $listen = [
        Registered::class => [
            SendWelcomeEmail::class,
            \App\Listeners\DispatchSaasUserRegistered::class,
        ],
        Login::class => [
            \App\Listeners\SelectCompanyOnLogin::class,
        ],

    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        //
    }
}
