<?php

namespace App\Services\Platform;

use App\Services\UserPlanService;
use App\User;
use Illuminate\Support\Collection;

class UserBillingPresenter
{
    protected UserPlanService $plans;

    public function __construct(UserPlanService $plans)
    {
        $this->plans = $plans;
    }

    public function statusLabel(User $user): string
    {
        if ($user->onGenericTrial()) {
            return 'Prueba';
        }

        $subscription = $user->primarySubscription();
        if (! $subscription) {
            return 'Sin suscripción';
        }

        return $this->mapStripeStatus($subscription->stripe_status);
    }

    public function publicStatusLabel(User $user): string
    {
        if ($user->onGenericTrial()) {
            return 'Prueba gratis';
        }

        if ($this->plans->manualPlanIsActive($user)) {
            return 'Activación manual';
        }

        $subscription = $user->primarySubscription();
        if (! $subscription) {
            return 'Sin suscripción activa';
        }

        return $this->mapStripeStatus($subscription->stripe_status);
    }

    public function statusBadgeClass(User $user): string
    {
        $subscription = $user->primarySubscription();
        if ($user->onGenericTrial()) {
            return 'bg-label-info';
        }
        if (! $subscription) {
            return 'bg-label-secondary';
        }

        switch ($subscription->stripe_status) {
            case 'active':
                return 'bg-label-success';
            case 'trialing':
                return 'bg-label-info';
            case 'past_due':
            case 'unpaid':
                return 'bg-label-danger';
            case 'canceled':
                return 'bg-label-warning';
            default:
                return 'bg-label-secondary';
        }
    }

    public function accountStatusLabel(User $user): string
    {
        if ($user->isSuspended()) {
            return 'Suspendida';
        }

        return 'Activa';
    }

    public function accountStatusBadgeClass(User $user): string
    {
        return $user->isSuspended() ? 'bg-label-warning' : 'bg-label-success';
    }

    public function accountStatusHint(User $user): ?string
    {
        if (! $user->isSuspended() || ! $user->suspended_reason) {
            return null;
        }

        $labels = [
            'trial_expired' => 'Trial caducado',
            'subscription_ended' => 'Suscripción finalizada',
            'admin' => 'Manual (admin)',
            'payment_failed' => 'Pago fallido',
        ];

        return $labels[$user->suspended_reason] ?? $user->suspended_reason;
    }

    public function effectivePlanLabel(User $user): string
    {
        return $this->plans->planPresentation($user)['label'] ?? '—';
    }

    public function planLabel(User $user): string
    {
        $presentation = $this->plans->planPresentation($user);
        $stripePlan = $this->stripeSubscriptionLabel($user);

        if ($stripePlan) {
            return $stripePlan . ' · efectivo: ' . ($presentation['label'] ?? '—');
        }

        return ($presentation['label'] ?? '—') . ' (manual / free)';
    }

    public function stripeSubscriptionLabel(User $user): ?string
    {
        $subscription = $user->primarySubscription();
        if (! $subscription || ! $subscription->planName()) {
            return null;
        }

        $map = config('billing.subscription_names', []);
        foreach ($map as $catalogKey => $name) {
            if ($subscription->planName() === $name) {
                return config('billing.display.' . $catalogKey)
                    ?? config('billing.price_catalog.' . $catalogKey . '.label')
                    ?? $subscription->planName();
            }
        }

        return $subscription->planName();
    }

    public function cardSummary(User $user): string
    {
        // Cashier 15/16 guardan pm_type/pm_last_four; las cuentas antiguas, card_brand/card_last_four.
        $brand = $user->pm_type ?: $user->card_brand;
        $last4 = $user->pm_last_four ?: $user->card_last_four;
        if (! $brand || ! $last4) {
            return '—';
        }

        return strtoupper($brand) . ' ···· ' . $last4;
    }

    public function stripeCustomerUrl(User $user): ?string
    {
        if (! $user->stripe_id) {
            return null;
        }

        $base = config('platform.stripe_dashboard_customer_url', 'https://dashboard.stripe.com/test/customers');
        if (! is_string($base) || trim($base) === '') {
            return null;
        }

        return rtrim($base, '/') . '/' . $user->stripe_id;
    }

    /**
     * @return Collection<int, mixed>
     */
    public function invoices(User $user): Collection
    {
        if (! $user->stripe_id) {
            return collect();
        }

        try {
            return collect($user->invoices());
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** @return array<int, array{key: string, label: string, enabled: bool}> */
    public function planFeatureList(User $user): array
    {
        $tier = $this->plans->tier($user);

        $items = [
            ['key' => 'menu_scan', 'label' => 'Escaneo IA de carta', 'enabled' => (bool) ($tier['menu_scan'] ?? false)],
            ['key' => 'videos', 'label' => 'Vídeos en platos', 'enabled' => (bool) ($tier['videos'] ?? false)],
            ['key' => 'translation', 'label' => 'Carta multilingüe', 'enabled' => (bool) ($tier['translation'] ?? false)],
            ['key' => 'pdf_menu', 'label' => 'Carta en PDF', 'enabled' => (bool) ($tier['pdf_menu'] ?? false)],
            ['key' => 'tvpik', 'label' => 'Pantallas (TVPik)', 'enabled' => (bool) ($tier['tvpik'] ?? false)],
            ['key' => 'priority_support', 'label' => 'Soporte prioritario', 'enabled' => (bool) ($tier['priority_support'] ?? false)],
            ['key' => 'whatsapp_support', 'label' => 'Soporte por WhatsApp', 'enabled' => (bool) ($tier['whatsapp_support'] ?? false)],
        ];

        return array_values(array_filter($items, function ($item) {
            return is_array($item) && !empty($item['label']);
        }));
    }

    /**
     * @return array{
     *   mode: string,
     *   current: array{label_caps: string, title: string, items: array<int, array{label: string, ok: bool}>, footer: array{label: string, disabled: bool}},
     *   upgrade: array{label_caps: string, title: string, badge: ?string, price_label: ?string, items: array<int, array{label: string, ok: bool}>, cta: array{label: string, href: ?string, portal: bool}},
     *   upgrades: array<int, array{label_caps: string, title: string, badge: ?string, price_label: ?string, items: array<int, array{label: string, ok: bool}>, cta: array{label: string, href: ?string, portal: bool}}>,
     *   bento: array{title: string, items: array<int, array{key: string, title: string, desc: string, icon: string, locked: bool}>}
     * }
     */
    public function planComparison(User $user): array
    {
        $presentation = $this->plans->planPresentation($user);
        $tier = $this->plans->tier($user);
        $tierKey = $this->plans->planKey($user);
        $hasAccess = $user->hasActiveSubscription();

        $isTrial = !empty($presentation['trial_active']);
        $trialDays = $presentation['trial_days_remaining'] ?? null;
        $trialEnds = $presentation['trial_ends_at_formatted'] ?? null;
        $isManual = !empty($presentation['manual_active']);

        $currentItems = $this->comparisonItemsForTier($tierKey, $tier);
        // Pagando de verdad = suscripción en Stripe que da acceso (la prueba gratuita no cuenta).
        $paying = (bool) $user->primarySubscription()?->grantsAccess();
        $upgrades = $this->buildPlanUpgradeOptions($user, $tierKey, $paying);

        $mode = 'default';
        if ($isTrial) {
            $mode = 'trial';
        } elseif ($hasAccess) {
            $mode = 'active';
        } elseif ($isManual) {
            $mode = 'manual';
        }

        $currentTitle = $tier['label'] ?? 'Plan';
        if ($isTrial) {
            $currentTitle = 'Prueba ' . ($tier['label'] ?? 'Pro');
        } elseif ($isManual) {
            $currentTitle = ($tier['label'] ?? 'Plan') . ' (manual)';
        }

        $bento = $this->bentoForUser($user);

        if ($isTrial) {
            $extra = [];
            if ($trialDays !== null) {
                $extra[] = ['label' => "Te quedan {$trialDays} " . ((int) $trialDays === 1 ? 'día' : 'días') . ' de prueba', 'ok' => true];
            }
            if ($trialEnds) {
                $extra[] = ['label' => "Finaliza el {$trialEnds}", 'ok' => true];
            }
            $currentItems = array_merge($extra, $currentItems);
        }

        $upgrade = $upgrades[0] ?? [
            'label_caps' => 'Mejora tu plan',
            'title' => 'Pro',
            'badge' => null,
            'price_label' => null,
            'items' => [],
            'cta' => ['label' => 'Contratar', 'href' => route('admin.settings') . '#plan', 'portal' => false],
        ];

        return [
            'mode' => $mode,
            'current' => [
                'label_caps' => 'Tu plan actual',
                'title' => $currentTitle,
                'items' => $currentItems,
                'footer' => [
                    'label' => 'Plan en uso',
                    'disabled' => true,
                ],
            ],
            'upgrade' => $upgrade,
            'upgrades' => $upgrades,
            'bento' => $bento,
        ];
    }

    /**
     * @return array<int, array{label_caps: string, title: string, badge: ?string, price_label: ?string, items: array<int, array{label: string, ok: bool}>, cta: array{label: string, href: ?string, portal: bool}}>
     */
    protected function buildPlanUpgradeOptions(User $user, string $currentTierKey, bool $paying): array
    {
        if (in_array($currentTierKey, ['plus', 'franchise'], true) && $paying) {
            return [];
        }

        // Sin suscripción pagada (gratis o en prueba) se puede contratar Pro o Plus;
        // pagando Pro, solo queda subir a Plus (por el portal).
        $targets = ($currentTierKey === 'free' || ! $paying) ? ['pro', 'plus'] : ['plus'];
        $options = [];

        foreach ($targets as $index => $targetKey) {
            $targetTier = array_merge(['key' => $targetKey], config('plans.tiers.' . $targetKey, []));
            $options[] = $this->buildPlanUpgradeCard($user, $currentTierKey, $targetKey, $targetTier, $paying, $index === 0 && ($currentTierKey === 'free' || ! $paying));
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $targetTier
     * @return array{label_caps: string, title: string, badge: ?string, price_label: ?string, items: array<int, array{label: string, ok: bool}>, cta: array{label: string, href: ?string, portal: bool}}
     */
    protected function buildPlanUpgradeCard(User $user, string $currentTierKey, string $targetKey, array $targetTier, bool $paying, bool $recommended): array
    {
        $items = $this->comparisonItemsForTier($targetKey, $targetTier);

        if ($targetKey === 'plus') {
            $items[] = ['label' => '1 pantalla TV incluida (carta + TV)', 'ok' => true];
        }

        $priceLabel = $targetTier['price_label'] ?? null;
        if ($targetKey === 'plus') {
            $priceLabel = '19,90 €/mes · carta + 1 pantalla';
        }

        $labelCaps = $currentTierKey === 'free' && $targetKey === 'pro'
            ? 'Revoluciona tu negocio'
            : ($targetKey === 'plus' ? 'Carta + pantalla TV' : 'Mejora tu plan');

        $badge = null;
        if ($recommended && $targetKey === 'pro') {
            $badge = 'Recomendado';
        } elseif ($targetKey === 'plus') {
            $badge = 'Carta + 1 pantalla';
        }

        // Sin suscripción en curso: Stripe Checkout del plan (mensual o anual).
        // Con suscripción: el cambio de plan se hace en el portal de Stripe.
        $cta = [
            'label' => $targetKey === 'plus' ? 'Contratar Plus' : ($paying || $currentTierKey === 'free' ? 'Mejorar a Pro' : 'Contratar Pro'),
            'href' => null,
            'portal' => false,
            'checkout' => $targetKey . '_monthly',
            'checkout_yearly' => $targetKey . '_yearly',
        ];

        // Con suscripción en Stripe el cambio de plan va por el portal. La prueba gratuita
        // de Webnu (sin Stripe) no es una suscripción: ahí se contrata con Checkout.
        $current = $user->primarySubscription();
        if ($paying || ($current && in_array($current->stripe_status, ['active', 'trialing', 'past_due'], true))) {
            $cta = ['label' => 'Cambiar a ' . ucfirst($targetKey), 'href' => route('admin.billing.portal'), 'portal' => true];
        }

        return [
            'label_caps' => $labelCaps,
            'title' => $targetTier['label'] ?? ucfirst($targetKey),
            'badge' => $badge,
            'price_label' => $priceLabel,
            'items' => $items,
            'cta' => $cta,
        ];
    }

    public function mrrContributionEur(User $user): float
    {
        if (! $user->hasActiveSubscription()) {
            return 0.0;
        }

        $subscription = $user->primarySubscription();
        if (! $subscription || ! in_array($subscription->stripe_status, ['active', 'trialing'], true)) {
            return 0.0;
        }

        $map = config('billing.subscription_names', []);
        foreach ($map as $catalogKey => $name) {
            if ($subscription->planName() === $name) {
                $cents = config('billing.price_catalog.' . $catalogKey . '.amount_cents');
                if ($cents) {
                    $monthly = ((int) $cents) / 100;
                    if (substr($catalogKey, -7) === '_yearly') {
                        return round($monthly / 12, 2);
                    }

                    return round($monthly, 2);
                }
            }
        }

        $mrr = config('platform.mrr', []);

        return (float) ($mrr['monthly_eur'] ?? 9.90);
    }

    protected function mapStripeStatus(?string $status): string
    {
        $map = [
            'active' => 'Activa',
            'trialing' => 'En prueba',
            'past_due' => 'Impago',
            'unpaid' => 'Impago',
            'canceled' => 'Cancelada',
            'incomplete' => 'Incompleta',
            'incomplete_expired' => 'Expirada',
        ];

        return $map[$status] ?? ucfirst((string) $status);
    }

    /**
     * @param array<string, mixed> $tier
     * @return array<int, array{label: string, ok: bool}>
     */
    protected function comparisonItemsForTier(string $tierKey, array $tier): array
    {
        $items = [];

        $maxCompanies = $tier['max_companies'] ?? null;
        if ($maxCompanies === null) {
            $items[] = ['label' => 'Negocios ilimitados', 'ok' => true];
        } else {
            $items[] = ['label' => "Hasta {$maxCompanies} negocio" . ((int) $maxCompanies === 1 ? '' : 's'), 'ok' => true];
        }

        $maxMenus = $tier['max_menus'] ?? null;
        if ($maxMenus === null) {
            $items[] = ['label' => 'Menús ilimitados', 'ok' => true];
        } else {
            $items[] = ['label' => "Hasta {$maxMenus} menú" . ((int) $maxMenus === 1 ? '' : 's'), 'ok' => true];
        }

        $items[] = [
            'label' => ($tier['videos'] ?? false) ? 'Vídeos en platos' : 'Sin vídeos en platos',
            'ok' => (bool) ($tier['videos'] ?? false),
        ];
        $items[] = [
            'label' => ($tier['translation'] ?? false) ? 'Carta multilingüe' : 'Sin carta multilingüe',
            'ok' => (bool) ($tier['translation'] ?? false),
        ];

        $items[] = [
            'label' => ($tier['whatsapp_support'] ?? false) ? 'Soporte por WhatsApp' : 'Sin soporte por WhatsApp',
            'ok' => (bool) ($tier['whatsapp_support'] ?? false),
        ];

        $items[] = [
            'label' => ($tier['show_webnu_badge'] ?? false) ? 'Incluye marca Webnu en la carta' : 'Sin marca Webnu en la carta',
            'ok' => !(bool) ($tier['show_webnu_badge'] ?? false),
        ];

        $menuScans = $tier['menu_scans'] ?? null;
        $scanPeriod = $tier['menu_scans_period'] ?? null;
        if ($menuScans === null) {
            $items[] = ['label' => 'Escaneo IA sin límite', 'ok' => true];
        } else {
            $suffix = '';
            if ($scanPeriod === 'monthly') {
                $suffix = ' / mes';
            } elseif ($scanPeriod === 'lifetime') {
                $suffix = ' (total)';
            }
            $items[] = ['label' => "Escaneo IA: {$menuScans}{$suffix}", 'ok' => true];
        }

        return $items;
    }

    /**
     * @return array{title: string, items: array<int, array{key: string, title: string, desc: string, icon: string, locked: bool}>}
     */
    protected function bentoForUser(User $user): array
    {
        $flags = $this->plans->featureFlags($user);

        $items = [
            [
                'key' => 'menu_scan',
                'title' => 'Optimización por IA',
                'desc' => 'Escanea tu carta y acelera la carga de platos con ayuda de IA.',
                'icon' => 'ti-brain',
                'locked' => empty($flags['menu_scan']),
            ],
            [
                'key' => 'videos',
                'title' => 'Vídeos en platos',
                'desc' => 'Añade vídeos a tus platos para una carta más atractiva.',
                'icon' => 'ti-movie',
                'locked' => empty($flags['videos']),
            ],
            [
                'key' => 'tvpik',
                'title' => 'TVPik y pantallas',
                'desc' => 'Muestra menús y promociones en TV con tu carta digital.',
                'icon' => 'ti-device-tv',
                'locked' => empty($flags['tvpik']),
            ],
        ];

        $hasLocked = false;
        foreach ($items as $it) {
            if (!empty($it['locked'])) {
                $hasLocked = true;
                break;
            }
        }

        return [
            'title' => 'Funciones que estás perdiendo',
            'items' => $hasLocked ? $items : [],
        ];
    }
}
