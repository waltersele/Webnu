<?php

namespace App\Services\Ai;

use App\MenuPreRegistration;
use App\PlatformAnalyticsDaily;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Colorful\Saas\Modules\AiUsage\Models\AiUsage as CoreAiUsage;

/** Informe de gasto en IA y rendimiento de «Tu carta en 1 minuto» para el panel. */
class AiUsageReport
{
    public const LABELS = [
        'carta_express_search' => 'Tu carta en 1 minuto · búsqueda en Google',
        'carta_express_web' => 'Tu carta en 1 minuto · lectura de la web',
        'carta_express_photo' => 'Tu carta en 1 minuto · foto o PDF',
        'menu_scan' => 'Escaneo de carta (clientes y comerciales)',
    ];

    public function __construct(private AiUsage $usage) {}

    /** @return array<string, mixed> */
    public function build(int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $ready = Schema::hasTable('saas_ai_usage');

        $byFeature = $ready ? CoreAiUsage::where('created_at', '>=', $from)
            ->selectRaw('function as feature, count(*) as calls, sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens, sum(cost_usd) as cost')
            ->groupBy('function')->orderByDesc('cost')->get()
            ->map(fn ($r) => [
                'label' => self::LABELS[$r->feature] ?? $r->feature,
                'calls' => (int) $r->calls,
                'input_tokens' => (int) $r->input_tokens,
                'output_tokens' => (int) $r->output_tokens,
                'cost' => (float) $r->cost,
                'per_call' => $r->calls ? (float) $r->cost / (int) $r->calls : 0.0,
            ])->all() : [];

        $daily = [];
        if ($ready) {
            $rows = CoreAiUsage::where('created_at', '>=', $from)->get(['created_at', 'cost_usd', 'function']);
            for ($d = 0; $d < $days; $d++) {
                $daily[$from->copy()->addDays($d)->format('Y-m-d')] = ['all' => 0.0, 'public' => 0.0];
            }
            foreach ($rows as $row) {
                $key = Carbon::parse($row->created_at)->format('Y-m-d');
                if (isset($daily[$key])) {
                    $daily[$key]['all'] += (float) $row->cost_usd;
                    if (str_starts_with($row->function, AiUsage::PUBLIC_PREFIX)) {
                        $daily[$key]['public'] += (float) $row->cost_usd;
                    }
                }
            }
        }

        $total = array_sum(array_column($byFeature, 'cost'));
        $publicCost = $ready ? (float) CoreAiUsage::where('created_at', '>=', $from)->where('function', 'like', AiUsage::PUBLIC_PREFIX . '%')->sum('cost_usd') : 0.0;

        $preAltas = MenuPreRegistration::where('created_at', '>=', $from)->where('source_meta->source', 'carta_express');
        $built = (clone $preAltas)->count();
        $claimed = (clone $preAltas)->whereNotNull('claimed_at')->count();
        $searches = $ready ? CoreAiUsage::where('created_at', '>=', $from)->where('function', 'carta_express_search')->count() : 0;
        $photos = $ready ? CoreAiUsage::where('created_at', '>=', $from)->where('function', 'carta_express_photo')->count() : 0;

        return [
            'roi' => $this->roi($from, $publicCost),
            'ready' => $ready,
            'from' => $from,
            'total' => $total,
            'today_public' => $this->usage->spentTodayUsd(),
            'budget' => $this->usage->publicBudgetUsd(),
            'by_feature' => $byFeature,
            'daily' => array_reverse($daily, true),
            'funnel' => [
                'searches' => $searches,
                'photos' => $photos,
                'built' => $built,
                'claimed' => $claimed,
                'cost' => $publicCost,
                'cost_per_menu' => $built ? $publicCost / $built : null,
                'cost_per_claim' => $claimed ? $publicCost / $claimed : null,
            ],
        ];
    }

    /**
     * ROI de «Tu carta en 1 minuto» para las cartas montadas en el periodo: cuántas acaban en
     * cuenta y en pago, cuánto pagan al mes (precio de su plan) y cuánto costó la IA.
     *
     * @return array<string, mixed>
     */
    private function roi(Carbon $from, float $costUsd): array
    {
        $count = fn (string $metric, string $dimension, bool $prefix = false) => Schema::hasTable('platform_analytics_dailies')
            ? (int) PlatformAnalyticsDaily::where('day', '>=', $from->format('Y-m-d'))->where('metric', $metric)
                ->where('dimension', $prefix ? 'like' : '=', $prefix ? $dimension . '%' : $dimension)->sum('count')
            : 0;

        $userIds = MenuPreRegistration::where('created_at', '>=', $from)
            ->where('source_meta->source', 'carta_express')
            ->whereNotNull('claimed_user_id')->pluck('claimed_user_id')->unique()->values();
        $mrr = $this->mrrOf($userIds->all());
        $rate = $this->usage->price('usd_to_eur');
        $costEur = $costUsd * $rate;

        return [
            'visits' => $count('landing_pageview', '/tu-carta-gratis'),
            'searches' => $count('carta_express', 'search'),
            'menus' => $count('carta_express', 'menu_ready'),
            'claimed' => $userIds->count(),
            'paying' => $mrr['accounts'],
            'mrr_eur' => $mrr['cents'] / 100,
            'cost_eur' => $costEur,
            'usd_to_eur' => $rate,
            // Un año de esas cuotas frente a lo gastado en IA en el periodo.
            'roi_year_pct' => $costEur > 0 ? ($mrr['cents'] / 100 * 12 - $costEur) / $costEur * 100 : null,
            'months_to_recover' => $mrr['cents'] > 0 ? $costEur / ($mrr['cents'] / 100) : null,
            'cost_per_paying_eur' => $mrr['accounts'] ? $costEur / $mrr['accounts'] : null,
        ];
    }

    /**
     * Cuota mensual de las cuentas que pagan (como el MRR del núcleo: activas o con impago en
     * gracia, anuales /12, por cantidad; las pruebas no suman).
     *
     * @param  list<int>  $userIds
     * @return array{cents: int, accounts: int}
     */
    private function mrrOf(array $userIds): array
    {
        if ($userIds === [] || ! Schema::hasTable('saas_subscriptions') || ! Schema::hasTable('saas_plan_prices')) {
            return ['cents' => 0, 'accounts' => 0];
        }

        $currency = strtolower((string) config('saas.billing.currency', 'eur'));
        $rows = DB::table('saas_subscriptions as s')
            ->join('saas_plans as p', 'p.key', '=', 's.plan_key')
            ->join('saas_plan_prices as pp', function ($join) use ($currency): void {
                $join->on('pp.plan_id', '=', 'p.id')->on('pp.interval', '=', 's.interval')->where('pp.currency', '=', $currency);
            })
            ->where('s.billable_type', (new User)->getMorphClass())
            ->whereIn('s.billable_id', $userIds)
            ->where(function ($q): void {
                $q->where('s.status', 'active')
                    ->orWhere(fn ($p) => $p->where('s.status', 'past_due')->where('s.grace_ends_at', '>', now()));
            })
            ->get(['pp.amount_cents', 's.interval', 's.quantity', 's.billable_id']);

        $cents = 0;
        $accounts = [];
        foreach ($rows as $row) {
            $amount = (int) $row->amount_cents * max(1, (int) $row->quantity);
            $cents += $row->interval === 'year' ? intdiv($amount, 12) : $amount;
            $accounts[$row->billable_id] = true;
        }

        return ['cents' => $cents, 'accounts' => count($accounts)];
    }
}
