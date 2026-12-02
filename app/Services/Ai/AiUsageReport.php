<?php

namespace App\Services\Ai;

use App\AiUsageLog;
use App\MenuPreRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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
        $ready = Schema::hasTable('ai_usage_logs');

        $byFeature = $ready ? AiUsageLog::where('created_at', '>=', $from)
            ->selectRaw('feature, count(*) as calls, sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens, sum(cost_usd) as cost')
            ->groupBy('feature')->orderByDesc('cost')->get()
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
            $rows = AiUsageLog::where('created_at', '>=', $from)->get(['created_at', 'cost_usd', 'feature']);
            for ($d = 0; $d < $days; $d++) {
                $daily[$from->copy()->addDays($d)->format('Y-m-d')] = ['all' => 0.0, 'public' => 0.0];
            }
            foreach ($rows as $row) {
                $key = Carbon::parse($row->created_at)->format('Y-m-d');
                if (isset($daily[$key])) {
                    $daily[$key]['all'] += $row->cost_usd;
                    if (str_starts_with($row->feature, AiUsage::PUBLIC_PREFIX)) {
                        $daily[$key]['public'] += $row->cost_usd;
                    }
                }
            }
        }

        $total = array_sum(array_column($byFeature, 'cost'));
        $publicCost = $ready ? (float) AiUsageLog::where('created_at', '>=', $from)->where('feature', 'like', AiUsage::PUBLIC_PREFIX . '%')->sum('cost_usd') : 0.0;

        $preAltas = MenuPreRegistration::where('created_at', '>=', $from)->where('source_meta->source', 'carta_express');
        $built = (clone $preAltas)->count();
        $claimed = (clone $preAltas)->whereNotNull('claimed_at')->count();
        $searches = $ready ? AiUsageLog::where('created_at', '>=', $from)->where('feature', 'carta_express_search')->count() : 0;
        $photos = $ready ? AiUsageLog::where('created_at', '>=', $from)->where('feature', 'carta_express_photo')->count() : 0;

        return [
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
}
