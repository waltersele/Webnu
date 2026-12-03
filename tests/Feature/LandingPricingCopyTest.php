<?php

namespace Tests\Feature;

use App\Http\Controllers\AiAssistantController;
use App\Support\LandingLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los precios de la portada solo prometen lo que el producto hace (ver config/plans.php).
 */
class LandingPricingCopyTest extends TestCase
{
    use RefreshDatabase;

    private function pricingHtml(string $locale): string
    {
        $html = $this->withHeader('Accept-Language', 'es-ES')->get(LandingLocale::homeUrl($locale))->assertOk()->getContent();
        $start = strpos($html, 'id="pricing"');
        $this->assertNotFalse($start, "Sin sección de precios en $locale");

        return substr($html, $start, strpos($html, '</section>', $start) - $start);
    }

    public function test_los_precios_reflejan_el_producto_en_los_seis_idiomas(): void
    {
        $assistant = ['es' => 'Asistente IA', 'en' => 'AI assistant', 'fr' => 'Assistant IA', 'de' => 'KI-Assistent', 'it' => 'Assistente IA', 'ca' => 'Assistent IA'];

        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $html = $this->pricingHtml($locale);
            $text = html_entity_decode(strip_tags($html), ENT_QUOTES);

            $this->assertStringContainsString($assistant[$locale], $text, "Falta el asistente IA en $locale");
            $this->assertStringContainsString('99', $text, "Falta el precio anual de Pro en $locale");
            $this->assertStringContainsString('199', $text, "Falta el precio anual de Plus en $locale");
            $this->assertMatchesRegularExpression('/\b4\b/', $text, "Faltan las 4 plantillas de Free en $locale");
            $this->assertStringNotContainsString('add-on', strtolower($text), "TVPik se vende como add-on en $locale");
            $this->assertStringNotContainsString('SLA', $text, "SLA prometido en $locale");
            $this->assertDoesNotMatchRegularExpression('/\b5 (plantillas|templates|modèles|Vorlagen|modelli|plantilles)\b/u', $text, "Free con 5 plantillas en $locale");
            $this->assertStringNotContainsString('data-wn-analytics-cta="plan_unknown"', $html, "Evento de plan sin nombre en $locale");
        }
    }

    public function test_las_lineas_negativas_salen_tachadas_en_todos_los_idiomas(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $features = __('landing.pricing.free.features', [], $locale);
            $negative = collect($features)->first(fn ($f) => preg_match('/^(sin|no|without|sans|ohne|senza|sense)\s/iu', strip_tags($f)));
            $this->assertNotNull($negative, "Free no dice qué le falta en $locale");

            $html = $this->pricingHtml($locale);
            $pos = strpos($html, $negative);
            $this->assertNotFalse($pos, "No aparece «{$negative}» en $locale");
            $before = substr($html, max(0, $pos - 400), 400);
            $this->assertStringContainsString('>close<', $before, "«{$negative}» sale con check verde en $locale");
        }
    }

    public function test_tvpik_figura_como_proximamente_y_sin_precio_de_pantallas(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $plus = implode(' ', __('landing.pricing.plus.features', [], $locale));
            $this->assertStringContainsString('TVPik', $plus);
            $this->assertDoesNotMatchRegularExpression('/[678]\s?€/u', $plus, "Precio de pantallas extra en $locale");
            $this->assertNotContains('sincroniza con TVs (TVPik)', __('landing.hero.feature_cycle', [], $locale));
        }
    }
}
