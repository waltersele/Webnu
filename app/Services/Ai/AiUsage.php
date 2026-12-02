<?php

namespace App\Services\Ai;

use App\PlatformSetting;
use Colorful\Saas\Modules\AiUsage\AiUsageRecorder;
use Colorful\Saas\Modules\AiUsage\Models\AiUsage as CoreAiUsage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Contabilidad del gasto en IA: cada llamada a Gemini queda registrada en el módulo ai_usage del
 * núcleo (tabla saas_ai_usage) con sus tokens y su coste, y las herramientas públicas tienen un
 * tope de gasto diario. Webnu calcula el coste (incluida la búsqueda en Google, que se paga por
 * petición) y se lo pasa al núcleo.
 *
 * La función que llama se indica con as(): AiUsage::as('carta_express_photo', fn () => …).
 */
class AiUsage
{
    /** Funciones públicas (sin cuenta), sujetas al tope diario. */
    public const PUBLIC_PREFIX = 'carta_express';

    private string $feature = 'menu_scan';

    private ?bool $ready = null;

    /**
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public function as(string $feature, callable $callback): mixed
    {
        $previous = $this->feature;
        $this->feature = $feature;
        try {
            return $callback();
        } finally {
            $this->feature = $previous;
        }
    }

    /** Registra una respuesta de Gemini (usa su usageMetadata). No rompe nunca el flujo. */
    public function record(?array $body, ?string $model, bool $grounded = false, bool $ok = true): void
    {
        if (! $this->ready()) {
            return;
        }
        try {
            $usage = is_array($body['usageMetadata'] ?? null) ? $body['usageMetadata'] : [];
            $input = (int) ($usage['promptTokenCount'] ?? 0) + (int) ($usage['toolUsePromptTokenCount'] ?? 0);
            // Los tokens de «pensamiento» se cobran como salida.
            $output = (int) ($usage['candidatesTokenCount'] ?? 0) + (int) ($usage['thoughtsTokenCount'] ?? 0);

            $cost = $input / 1_000_000 * $this->price('input_per_million')
                + $output / 1_000_000 * $this->price('output_per_million');
            if ($grounded && $this->groundedToday() >= (int) $this->price('grounded_free_per_day')) {
                $cost += $this->price('grounded_per_request');
            }

            app(AiUsageRecorder::class)->record(
                function: mb_substr($this->feature, 0, 64),
                accountId: $this->accountId(),
                provider: 'gemini',
                model: mb_substr((string) ($body['modelVersion'] ?? $model ?? ''), 0, 96),
                inputTokens: $input,
                outputTokens: $output,
                costUsd: round($cost, 6),
                meta: array_filter([
                    'grounded' => $grounded ?: null,
                    'ok' => $ok ? null : false,
                    'ip_hash' => $this->ipHash(),
                ], fn ($v) => $v !== null),
            );
        } catch (\Throwable $e) {
            Log::warning('ai-usage: no se pudo registrar el gasto', ['error' => $e->getMessage()]);
        }
    }

    public function spentTodayUsd(string $featurePrefix = self::PUBLIC_PREFIX): float
    {
        if (! $this->ready()) {
            return 0.0;
        }

        return (float) CoreAiUsage::where('created_at', '>=', now()->startOfDay())
            ->where('function', 'like', $featurePrefix . '%')
            ->sum('cost_usd');
    }

    public function publicBudgetUsd(): float
    {
        return $this->price('public_daily_budget_usd');
    }

    /** ¿Se ha gastado ya el tope diario de las herramientas públicas? (0 = sin tope) */
    public function publicBudgetReached(): bool
    {
        $budget = $this->publicBudgetUsd();
        if ($budget <= 0) {
            return false;
        }
        $reached = $this->spentTodayUsd() >= $budget;
        if ($reached) {
            Log::warning('ai-usage: tope diario de «Tu carta en 1 minuto» alcanzado', ['budget_usd' => $budget]);
        }

        return $reached;
    }

    /** Precio: Ajustes («Gasto de IA») y, si no, config/ai_costs.php. */
    public function price(string $key): float
    {
        $value = PlatformSetting::getValue('ai_costs_' . $key);

        return is_numeric($value) ? (float) $value : (float) config('ai_costs.' . $key, 0);
    }

    private function groundedToday(): int
    {
        // meta se guarda como JSON compacto; LIKE funciona igual en SQLite y MariaDB.
        return CoreAiUsage::where('created_at', '>=', now()->startOfDay())->where('meta', 'like', '%"grounded":true%')->count();
    }

    /** Cuenta del usuario que lo usa (vacío en las herramientas públicas). */
    private function accountId(): string
    {
        try {
            return (string) (auth()->id() ?? '');
        } catch (\Throwable) {
            return '';
        }
    }

    private function ipHash(): ?string
    {
        $ip = app()->runningInConsole() ? null : request()?->ip();

        return $ip ? hash('sha256', $ip . '|' . config('app.key')) : null;
    }

    private function ready(): bool
    {
        try {
            return $this->ready ??= Schema::hasTable('saas_ai_usage');
        } catch (\Throwable) {
            return false;
        }
    }
}
