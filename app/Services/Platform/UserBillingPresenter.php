<?php

namespace App\Services\Platform;

use App\Mcp\AssistantAccess;
use App\Services\CompanyTemplatesCatalog;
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
        $paying = $user->hasPaidSubscription();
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
            // En prueba, la tarjeta de Pro ya enumera lo que incluye: aquí solo los datos de la prueba.
            $currentItems = [];
            if ($trialDays !== null) {
                $currentItems[] = ['label' => "Te quedan {$trialDays} " . ((int) $trialDays === 1 ? 'día' : 'días') . ' de prueba', 'ok' => true];
            }
            if ($trialEnds) {
                $currentItems[] = ['label' => "Termina el {$trialEnds}", 'ok' => true];
            }
            $currentItems[] = ['label' => 'Después pasas al plan Free si no contratas', 'ok' => true];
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
        $isTrialOfTarget = ! $paying
            && ! empty($this->plans->planPresentation($user)['trial_active'])
            && $currentTierKey === $targetKey;

        if ($targetKey === 'plus') {
            $items = $this->plusExtrasOverPro($targetTier);
        } else {
            $items = array_values(array_filter(
                $this->comparisonItemsForTier($targetKey, $targetTier),
                fn (array $item) => ! empty($item['ok'])
            ));
        }

        $priceLabel = $targetTier['price_label'] ?? null;

        if ($isTrialOfTarget) {
            $labelCaps = 'Lo que tienes en la prueba';
        } elseif ($targetKey === 'plus') {
            $labelCaps = 'Sin límites';
        } elseif ($currentTierKey === 'free') {
            $labelCaps = 'Más ventas desde tu carta';
        } else {
            $labelCaps = 'Mejora tu plan';
        }

        $badge = null;
        if ($isTrialOfTarget) {
            $badge = 'Tu prueba';
        } elseif ($recommended && $targetKey === 'pro') {
            $badge = 'Recomendado';
        }

        // Sin suscripción en curso: Stripe Checkout del plan (mensual o anual).
        // Con suscripción: el cambio de plan se hace en el portal de Stripe.
        $cta = [
            'label' => $isTrialOfTarget
                ? 'Seguir con ' . ($targetTier['label'] ?? 'Pro')
                : ($targetKey === 'plus' ? 'Contratar Plus' : ($currentTierKey === 'free' ? 'Mejorar a Pro' : 'Contratar Pro')),
            'href' => null,
            'portal' => false,
            'checkout' => $targetKey . '_monthly',
            'checkout_yearly' => $targetKey . '_yearly',
            'yearly_saving' => $this->yearlySavingLabel($targetKey),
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

    /** «2 meses gratis» si el precio anual equivale a pagar menos meses que 12. */
    protected function yearlySavingLabel(string $tierKey): ?string
    {
        $monthly = (int) config('billing.price_catalog.' . $tierKey . '_monthly.amount_cents', 0);
        $yearly = (int) config('billing.price_catalog.' . $tierKey . '_yearly.amount_cents', 0);
        if ($monthly <= 0 || $yearly <= 0) {
            return null;
        }

        $freeMonths = (int) floor(($monthly * 12 - $yearly) / $monthly + 0.01);

        return $freeMonths >= 1 ? $freeMonths . ($freeMonths === 1 ? ' mes gratis' : ' meses gratis') : null;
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
     * Lista de un plan, sacada de config/plans.php: primero lo que aporta valor, después los límites.
     *
     * @param array<string, mixed> $tier
     * @return array<int, array{label: string, ok: bool}>
     */
    protected function comparisonItemsForTier(string $tierKey, array $tier): array
    {
        $items = [];

        $assistant = in_array($tierKey, AssistantAccess::PAID_PLANS, true);
        $items[] = [
            'label' => $assistant ? 'Asistente IA: edita tu carta desde ChatGPT, Claude o Gemini' : 'Sin asistente IA',
            'ok' => $assistant,
        ];

        $menuScans = $tier['menu_scans'] ?? null;
        $scanPeriod = $tier['menu_scans_period'] ?? null;
        if ($menuScans === null) {
            $items[] = ['label' => 'Escaneo IA de carta sin límite', 'ok' => true];
        } else {
            $suffix = $scanPeriod === 'monthly' ? ' al mes' : ($scanPeriod === 'lifetime' ? ' en total' : '');
            $items[] = ['label' => "Escaneo IA de carta: {$menuScans}{$suffix}", 'ok' => true];
        }

        $translation = (bool) ($tier['translation'] ?? false);
        $maxLocales = array_key_exists('translation_max_locales', $tier) ? $tier['translation_max_locales'] : 0;
        if (! $translation) {
            $items[] = ['label' => 'Carta en un solo idioma', 'ok' => false];
        } elseif ($maxLocales === null) {
            $items[] = ['label' => 'Carta traducida a los 8 idiomas', 'ok' => true];
        } else {
            $items[] = ['label' => 'Carta en ' . (1 + (int) $maxLocales) . ' idiomas (el tuyo + ' . (int) $maxLocales . ')', 'ok' => true];
        }

        $items[] = $tierKey === 'free'
            ? ['label' => count($this->plans->freeTemplateKeys()) . ' plantillas de diseño', 'ok' => true]
            : ['label' => 'Todas las plantillas (' . count(app(CompanyTemplatesCatalog::class)->galleryKeys()) . ')', 'ok' => true];

        $items[] = [
            'label' => ($tier['videos'] ?? false) ? 'Vídeos en los platos' : 'Sin vídeos en los platos',
            'ok' => (bool) ($tier['videos'] ?? false),
        ];
        $items[] = [
            'label' => ($tier['chef_suggestions'] ?? false) ? 'Sugerencias del chef destacadas' : 'Sin sugerencias del chef',
            'ok' => (bool) ($tier['chef_suggestions'] ?? false),
        ];
        $items[] = [
            'label' => ($tier['pdf_menu'] ?? false) ? 'Carta en PDF para imprimir' : 'Sin carta en PDF',
            'ok' => (bool) ($tier['pdf_menu'] ?? false),
        ];

        $items[] = [
            'label' => ($tier['show_webnu_badge'] ?? false) ? 'Con la marca «by Webnu» en la carta' : 'Sin la marca Webnu en la carta',
            'ok' => ! (bool) ($tier['show_webnu_badge'] ?? false),
        ];

        $maxCompanies = $tier['max_companies'] ?? null;
        $items[] = $maxCompanies === null
            ? ['label' => 'Cartas ilimitadas', 'ok' => true]
            : ['label' => (int) $maxCompanies === 1 ? '1 carta' : "Hasta {$maxCompanies} cartas", 'ok' => true];

        $maxMenus = $tier['max_menus'] ?? null;
        $items[] = $maxMenus === null
            ? ['label' => 'Menús ilimitados', 'ok' => true]
            : ['label' => (int) $maxMenus === 1 ? '1 menú' : "Hasta {$maxMenus} menús en total", 'ok' => true];

        if ($tier['priority_support'] ?? false) {
            $items[] = ['label' => 'Soporte prioritario', 'ok' => true];
        } else {
            $items[] = [
                'label' => ($tier['whatsapp_support'] ?? false) ? 'Soporte por WhatsApp' : 'Soporte por email',
                'ok' => true,
            ];
        }

        return $items;
    }

    /**
     * Plus se presenta como «todo lo de Pro, sin límites»: solo lo que cambia respecto a Pro.
     * TVPik aún no está disponible: sale como «próximamente», sin precio de pantallas.
     *
     * @param array<string, mixed> $plusTier
     * @return array<int, array{label: string, ok: bool}>
     */
    protected function plusExtrasOverPro(array $plusTier): array
    {
        $proLabels = array_column($this->comparisonItemsForTier('pro', (array) config('plans.tiers.pro', [])), 'label');

        $items = [['label' => 'Todo lo de Pro, y además:', 'ok' => true]];
        foreach ($this->comparisonItemsForTier('plus', $plusTier) as $item) {
            if (! empty($item['ok']) && ! in_array($item['label'], $proLabels, true)) {
                $items[] = $item;
            }
        }

        if ($plusTier['tvpik'] ?? false) {
            $items[] = ['label' => 'TVPik, tu carta en la TV del local (próximamente)', 'ok' => true];
        }

        return $items;
    }

    /**
     * Funciones que el usuario aún no tiene, cada una con el plan que la desbloquea.
     *
     * @return array{title: string, items: array<int, array{key: string, title: string, desc: string, icon: string, locked: bool, unlock: string}>}
     */
    protected function bentoForUser(User $user): array
    {
        $flags = $this->plans->featureFlags($user);
        $tierKey = $this->plans->planKey($user);
        $proLabel = config('plans.tiers.pro.label', 'Pro');

        $candidates = [
            [
                'key' => 'assistant',
                'title' => 'Asistente IA',
                'desc' => 'Pide los cambios a ChatGPT, Claude o Gemini y apruébalos tú.',
                'icon' => 'ti-message-chatbot',
                'locked' => ! in_array($tierKey, AssistantAccess::PAID_PLANS, true),
            ],
            [
                'key' => 'translation',
                'title' => 'Carta en otros idiomas',
                'desc' => 'Traducción automática y selector de idioma para turistas.',
                'icon' => 'ti-world',
                'locked' => empty($flags['translation']),
            ],
            [
                'key' => 'videos',
                'title' => 'Vídeos en platos',
                'desc' => 'Enseña el plato en movimiento dentro de la carta.',
                'icon' => 'ti-movie',
                'locked' => empty($flags['videos']),
            ],
            [
                'key' => 'pdf_menu',
                'title' => 'Carta en PDF',
                'desc' => 'La misma carta, lista para imprimir.',
                'icon' => 'ti-file-type-pdf',
                'locked' => empty($flags['pdf_menu']),
            ],
        ];

        // Solo lo que falta: mezclar funciones activas y bloqueadas confundía.
        $items = [];
        foreach ($candidates as $item) {
            if (! $item['locked']) {
                continue;
            }
            $tier = config('upgrade_triggers.copy.' . $item['key'] . '.price_tier', 'pro');
            $item['unlock'] = 'Desbloquear con ' . config('plans.tiers.' . $tier . '.label', $proLabel);
            $items[] = $item;
            if (count($items) === 3) {
                break;
            }
        }

        return [
            'title' => 'Lo que desbloqueas con ' . $proLabel,
            'items' => $items,
        ];
    }
}
