<?php

use Colorful\Saas\Modules\Marketing\MarketingSequenceCatalog;
use Colorful\Saas\Modules\Marketing\MarketingTemplateEditor;
use Colorful\Saas\Modules\Marketing\Models\MarketingCampaign;
use Colorful\Saas\Modules\Marketing\Models\MarketingTemplate;
use Colorful\Saas\Modules\Marketing\Models\MarketingTrigger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Secuencias del núcleo con los textos de Webnu (solo añade; no borra ni pisa nada).
 *
 * - «Onboarding» sin el paso de bienvenida: Webnu ya envía su correo de bienvenida
 *   a todos (SendWelcomeEmail) y no debe llegar dos veces. Queda el recordatorio
 *   de «carta sin terminar» al día siguiente.
 * - Plantillas en español para onboarding.stuck, activation.nudge y reactivation.idle.
 *   El instalador del núcleo crea el resto de campañas y respeta estas plantillas
 *   porque solo crea las que faltan.
 * - Todo se puede editar o pausar después en /panel (Marketing).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_marketing_campaigns') || ! Schema::hasTable('saas_marketing_templates')) {
            return;
        }

        $url = rtrim((string) config('app.url'), '/');
        $panel = $url . '/admin/onboarding';
        $sections = $url . '/admin/sections';

        $templates = [
            'onboarding.stuck' => [
                'Tu carta está a medio hacer',
                "Hola {{name}}:\n\nEmpezaste a crear tu carta digital en Webnu, pero aún no está terminada. Te quedan pocos pasos: añade tus platos con su precio, elige el diseño y descarga tu código QR.\n\nSigue donde lo dejaste: {$panel}",
            ],
            'activation.nudge' => [
                'Tu código QR te está esperando',
                "Hola {{name}}:\n\nTodavía no has publicado tu carta. Con ella tus clientes ven platos, precios y alérgenos desde el móvil y tú cambias un precio en segundos sin reimprimir.\n\nTermina tu carta: {$sections}\n\n¿Tienes la carta en papel o en PDF? Súbela y Webnu la convierte en carta digital con IA.",
            ],
            'reactivation.idle' => [
                '¿Tu carta sigue al día?',
                "Hola {{name}}:\n\nHace un par de semanas que no actualizas tu carta en Webnu. Si han cambiado precios, platos del día o temporada, puedes cambiarlos en un momento y tus clientes lo verán al instante con el mismo QR.\n\nRevisa tu carta: {$sections}",
            ],
        ];

        DB::transaction(function () use ($templates): void {
            if (! MarketingCampaign::query()->where('key', 'onboarding')->exists()) {
                $definition = collect(MarketingSequenceCatalog::all())->firstWhere('key', 'onboarding');

                $campaign = MarketingCampaign::query()->create([
                    'key' => 'onboarding',
                    'name' => 'Onboarding',
                    'kind' => MarketingCampaign::KIND_SEQUENCE,
                    'status' => MarketingCampaign::STATUS_ACTIVE,
                    'send_once' => true,
                ]);

                foreach ($definition?->steps ?? [] as $step) {
                    if ($step->key === 'welcome') {
                        continue;
                    }

                    MarketingTrigger::query()->create([
                        'campaign_id' => $campaign->id,
                        'key' => $step->key,
                        'position' => $step->position,
                        'event' => $step->event,
                        'delay_minutes' => $step->delayMinutes,
                        'template_key' => $step->templateKey,
                        'send_once' => $step->sendOnce,
                        'conditions' => $step->conditions,
                    ]);
                }
            }

            $editor = app(MarketingTemplateEditor::class);

            foreach ($templates as $key => [$subject, $body]) {
                if (MarketingTemplate::query()->where('key', $key)->where('locale', 'es')->exists()) {
                    continue;
                }

                $editor->publish($editor->create($key, 'es', $subject, $body . "\n\n{{unsubscribe_url}}"));
            }
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás automática: las campañas se pausan desde /panel.
    }
};
