<?php

namespace App;

use App\Services\UserPlanService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\CustomResetPasswordNotification;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Cashier\Billable;
use Colorful\Saas\Contracts\Billable as SaasBillable;
use Colorful\Saas\Contracts\HasSaasAccount;
use Colorful\Saas\Auth\Concerns\HasTwoFactorAuthentication;
use Colorful\Saas\Auth\Concerns\HasSaasUserNotes;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements HasSaasAccount, SaasBillable, FilamentUser, HasLocalePreference
{
    use HasFactory, Notifiable, HasRoles, Billable, HasTwoFactorAuthentication, HasSaasUserNotes, \Laravel\Sanctum\HasApiTokens;

    /**
     * @return \Database\Factories\UserFactory
     */
    protected static function newFactory()
    {
        return \Database\Factories\UserFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'slug', 'email', 'google_id', 'password', 'plan', 'trial_plan_key', 'tvpik_extra_screens', 'onboarding_step', 'onboarding_completed_at',
        'profile_wizard_dismissed_at',
        'api_token', 'tvpik_api_token', 'tvpik_connected_at', 'tvpik_org_id',
        'stripe_id', 'card_brand', 'card_last_four', 'pm_type', 'pm_last_four', 'trial_ends_at',
        'manual_plan_key', 'manual_plan_until', 'manual_plan_note',
        'phone', 'legal_name', 'tax_id', 'billing_address', 'billing_postal_code', 'billing_city', 'billing_country',
        'suspended_at', 'suspended_reason', 'suspension_snapshot', 'suspended_by',
        'locale',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'api_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'manual_plan_until' => 'datetime',
        'onboarding_completed_at' => 'datetime',
        'profile_wizard_dismissed_at' => 'datetime',
        'tvpik_connected_at' => 'datetime',
        'suspended_at' => 'datetime',
        'suspension_snapshot' => 'array',
        'ai_apply_from_chat' => 'boolean',
    ];

    public function setTvpikApiTokenAttribute(?string $value): void
    {
        $this->attributes['tvpik_api_token'] = $value ? encrypt($value) : null;
    }

    public function plainTvpikApiToken(): ?string
    {
        if (empty($this->attributes['tvpik_api_token'])) {
            return null;
        }

        try {
            return decrypt($this->attributes['tvpik_api_token']);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function isTvpikConnected(): bool
    {
        return $this->tvpik_connected_at !== null && $this->plainTvpikApiToken() !== null;
    }

    public function tvpikScreenLinks()
    {
        return $this->hasMany(TvpikScreenLink::class);
    }

    //Sobrescribimos el metodo de envio de email para que coja formato a nuestro gusto
    /**
     * Idioma de los emails al cliente. Sin idioma guardado (usuarios antiguos)
     * se usa el de la petición en curso (pantallas de acceso) o español.
     */
    public function preferredLocale(): ?string
    {
        return \App\Support\LandingLocale::isSupported($this->locale) ? $this->locale : null;
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    public function companies()
    {
        return $this->hasMany(Company::class);
    }

    public function resolveSlug(): string
    {
        if (!empty($this->slug)) {
            return $this->slug;
        }

        $newSlug = self::generateUniqueSlug($this->name ?: ($this->legal_name ?: ('user-' . ($this->id ?? 'tmp'))), $this->id);
        $this->slug = $newSlug;

        if ($this->exists && $this->id) {
            \Illuminate\Support\Facades\DB::table($this->getTable())
                ->where('id', $this->id)
                ->update(['slug' => $newSlug]);
        }

        return $newSlug;
    }

    public static function generateUniqueSlug(?string $source, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug((string) $source);
        if ($base === '') {
            $base = 'user-' . ($ignoreId ?: \Illuminate\Support\Str::random(6));
        }
        $base = substr($base, 0, 110);

        $candidate = $base;
        $i = 2;
        while (self::where('slug', $candidate)
            ->when($ignoreId, function ($q) use ($ignoreId) { $q->where('id', '!=', $ignoreId); })
            ->exists()) {
            $candidate = $base . '-' . $i++;
        }
        return $candidate;
    }

    public function isSuperAdmin(): bool
    {
        $emails = config('platform.super_admin_emails', []);
        if (in_array($this->email, $emails, true)) {
            return true;
        }

        return $this->hasRole('super-admin');
    }

    public function isSalesRep(): bool
    {
        return $this->hasRole('sales-rep');
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function suspendedBy()
    {
        return $this->belongsTo(self::class, 'suspended_by');
    }

    public function salesHandoffs()
    {
        return $this->hasMany(SalesHandoff::class, 'sales_rep_user_id');
    }

    /** Suscripciones de Webnu en el billing del núcleo (saas_subscriptions). */
    public function saasSubscriptions()
    {
        return $this->morphMany(\Colorful\Saas\Modules\Billing\Models\Subscription::class, 'billable');
    }

    /** Prueba sin tarjeta de Webnu (users.trial_ends_at), independiente de Stripe. */
    public function onGenericTrial(): bool
    {
        if ($this->trial_ends_at === null || ! $this->trial_ends_at->isFuture()) {
            return false;
        }

        // Quien ya paga en Stripe deja de estar «en prueba»: manda la suscripción
        // (plan, etiqueta y días restantes), no la prueba gratuita de Webnu.
        return ! $this->hasPaidSubscription();
    }

    /** Suscripción en Stripe (núcleo) que da acceso de pago. La prueba gratuita no cuenta. */
    public function hasPaidSubscription(): bool
    {
        return (bool) $this->primarySubscription()?->grantsAccess();
    }

    public function hasActiveSubscription(): bool
    {
        if ($this->onGenericTrial()) {
            return true;
        }

        return (bool) $this->primarySubscription()?->grantsAccess();
    }

    /** Suscripción abierta (o la última) en el núcleo, con la interfaz que usan las pantallas de Webnu. */
    public function primarySubscription(): ?\App\Saas\Billing\WebnuSubscription
    {
        if (config('saas.modules.billing') !== true) {
            return null;
        }

        $subscriptions = $this->relationLoaded('saasSubscriptions')
            ? $this->saasSubscriptions
            : $this->saasSubscriptions()->get();

        $subscription = $subscriptions->first(fn ($s) => $s->status !== \Colorful\Saas\Modules\Billing\SubscriptionData::CANCELED)
            ?? $subscriptions->sortByDesc('id')->first();

        return $subscription ? new \App\Saas\Billing\WebnuSubscription($subscription) : null;
    }

    public function scopeWithBillingSummary($query)
    {
        return $query->withCount('companies')->with('saasSubscriptions');
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function planService(): UserPlanService
    {
        return app(UserPlanService::class);
    }

    public function planKey(): string
    {
        return $this->planService()->planKey($this);
    }

    /* ---- Contratos del núcleo SaaS (colorful/saas-core) ---- */

    /** Panel Filament del núcleo (/panel): solo superadmins de Webnu. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSuperAdmin();
    }

    /** El panel del core lee la suspensión propia de Webnu (UserSuspensionService). */
    public function isSaasSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** En Webnu la cuenta es el propio usuario (1:1). */
    public function saasAccountId(): int|string
    {
        return $this->getKey();
    }

    /** Cliente de Stripe que ya guarda Cashier en users.stripe_id. */
    public function stripeCustomerId(): ?string
    {
        return $this->stripe_id ?: null;
    }

    public function billingEmail(): string
    {
        return (string) $this->email;
    }

    /**
     * @return array{legal_name: string|null, tax_id: string|null, country: string|null, address: string|null}
     */
    public function taxProfile(): array
    {
        $address = trim(implode(', ', array_filter([
            $this->billing_address,
            trim(($this->billing_postal_code ?? '') . ' ' . ($this->billing_city ?? '')),
        ])));

        return [
            'legal_name' => $this->legal_name ?: null,
            'tax_id' => $this->tax_id ?: null,
            'country' => $this->billing_country ?: null,
            'address' => $address !== '' ? $address : null,
        ];
    }
}
