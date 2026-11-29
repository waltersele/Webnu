<?php

namespace App\Mcp;

use App\Services\Platform\UserBillingPresenter;
use App\User;
use Colorful\Saas\Contracts\McpTool;
use Colorful\Saas\Modules\Mcp\McpPrincipal;
use InvalidArgumentException;

/**
 * Cuentas de Webnu para segmentar campañas (sin email ni nombre: minimización de datos).
 * Cada fila: id, plan efectivo, facturación, onboarding, negocios publicados, prueba y alta.
 */
class AccountsSegmentTool implements McpTool
{
    private const SEGMENTS = ['all', 'trialing', 'trial_ending', 'paying', 'free', 'past_due', 'suspended', 'onboarding_incomplete', 'no_published_menu'];

    public function name(): string
    {
        return 'webnu_accounts_segment';
    }

    public function description(): string
    {
        return 'Webnu: cuentas de un segmento (trialing, trial_ending, paying, free, past_due, suspended, onboarding_incomplete, no_published_menu) con plan, estado de facturación, onboarding y negocios. Sin datos personales.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'segment' => ['type' => 'string', 'enum' => self::SEGMENTS],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
            ],
            'required' => ['segment'],
            'additionalProperties' => false,
        ];
    }

    public function scope(): string
    {
        return 'mcp:read';
    }

    public function adminOnly(): bool
    {
        return true;
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        if (! $principal->seesAllAccounts()) {
            throw new InvalidArgumentException('Solo para superadmin.');
        }

        $segment = (string) ($arguments['segment'] ?? 'all');
        if (! in_array($segment, self::SEGMENTS, true)) {
            throw new InvalidArgumentException('Segmento no válido.');
        }
        $limit = min((int) ($arguments['limit'] ?? 50), (int) config('saas.mcp.max_rows', 50));

        $query = User::query()
            ->withCount(['companies', 'companies as published_companies_count' => fn ($q) => $q->where('enabled', true)])
            ->with('subscriptions')
            ->orderByDesc('created_at');

        match ($segment) {
            'trialing' => $query->where('trial_ends_at', '>', now()),
            'trial_ending' => $query->whereBetween('trial_ends_at', [now(), now()->addDays(7)]),
            'paying' => $query->whereHas('subscriptions', fn ($q) => $q->whereIn('stripe_status', ['active', 'trialing'])),
            'past_due' => $query->whereHas('subscriptions', fn ($q) => $q->where('stripe_status', 'past_due')),
            'free' => $query->whereDoesntHave('subscriptions', fn ($q) => $q->whereIn('stripe_status', ['active', 'trialing', 'past_due']))
                ->where(fn ($q) => $q->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', now())),
            'suspended' => $query->whereNotNull('suspended_at'),
            'onboarding_incomplete' => $query->whereNull('onboarding_completed_at'),
            'no_published_menu' => $query->whereDoesntHave('companies', fn ($q) => $q->where('enabled', true)),
            default => null,
        };

        $total = (clone $query)->count();
        $presenter = app(UserBillingPresenter::class);

        $rows = $query->limit($limit)->get()->map(fn (User $u) => [
            'account_id' => (string) $u->saasAccountId(),
            'plan' => $presenter->effectivePlanLabel($u),
            'billing' => $presenter->statusLabel($u),
            'onboarding' => $u->onboarding_completed_at ? 'completed' : 'step_' . (int) $u->onboarding_step,
            'companies' => (int) $u->companies_count,
            'published_companies' => (int) $u->published_companies_count,
            'trial_ends_at' => $u->trial_ends_at?->toDateString(),
            'suspended' => $u->suspended_at !== null,
            'signed_up_at' => $u->created_at?->toDateString(),
        ])->all();

        return ['segment' => $segment, 'total' => $total, 'returned' => count($rows), 'accounts' => $rows];
    }
}
