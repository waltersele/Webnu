<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El gasto de IA pasa al módulo ai_usage del núcleo (saas_ai_usage). Copia lo registrado en
 * ai_usage_logs. No borra ni modifica ai_usage_logs: queda como copia de lo anterior.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_usage_logs') || ! Schema::hasTable('saas_ai_usage')) {
            return;
        }
        // Idempotente: si ya hay filas copiadas, no se repite.
        if (DB::table('saas_ai_usage')->where('meta', 'like', '%"copied_from":"ai_usage_logs"%')->exists()) {
            return;
        }

        DB::table('ai_usage_logs')->orderBy('id')->chunk(500, function ($rows) {
            DB::table('saas_ai_usage')->insert($rows->map(fn ($r) => [
                'account_id' => '',
                'function' => mb_substr((string) $r->feature, 0, 64),
                'provider' => 'gemini',
                'model' => mb_substr((string) ($r->model ?? ''), 0, 96),
                'units' => 1,
                'input_tokens' => (int) $r->input_tokens,
                'output_tokens' => (int) $r->output_tokens,
                'cost_usd' => $r->cost_usd,
                'meta' => json_encode(array_filter([
                    'grounded' => $r->grounded ? true : null,
                    'ok' => $r->ok ? null : false,
                    'ip_hash' => $r->ip_hash,
                    'copied_from' => 'ai_usage_logs',
                ], fn ($v) => $v !== null)),
                'created_at' => $r->created_at,
                'updated_at' => $r->updated_at,
            ])->all());
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás destructiva: las filas copiadas se quedan.
    }
};
