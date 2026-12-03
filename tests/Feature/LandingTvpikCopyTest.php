<?php

namespace Tests\Feature;

use App\Http\Controllers\AiAssistantController;
use App\Support\LandingLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TVPik aún no está operativo en plataformas: la portada lo presenta como «próximamente».
 */
class LandingTvpikCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_tvpik_sale_como_proximamente_en_los_seis_idiomas(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $html = $this->withHeader('Accept-Language', 'es-ES')->get(LandingLocale::homeUrl($locale))->assertOk()->getContent();
            $start = strpos($html, 'id="tvpik"');
            $this->assertNotFalse($start, "Sin sección TVPik en $locale");
            $section = substr($html, $start, strpos($html, '</section>', $start) - $start);
            $text = html_entity_decode(strip_tags($section), ENT_QUOTES);

            $this->assertStringContainsString(__('landing.tvpik.badge', [], $locale), $text, "Falta «próximamente» en $locale");
            $this->assertStringNotContainsStringIgnoringCase('add-on', $text, "Add-on en $locale");
            $this->assertStringNotContainsString('EN VIVO', $text, "«EN VIVO» en $locale");
            $this->assertStringNotContainsString('Fire Stick', $text, "Promesa de hardware en $locale");
            $this->assertSame(1, substr_count($section, '>' . __('landing.tvpik.feat_sync_value', [], $locale) . '<'), "«Sincronizado» repetido en $locale");
        }
    }

    public function test_sin_promesa_de_ventas_ni_textos_sueltos(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $tvpik = require lang_path($locale . '/landing.php');
            foreach (['benefit_sales_title', 'benefit_sales_desc', 'stats_sales_label', 'stats_sales_value', 'pricing_link'] as $key) {
                $this->assertArrayNotHasKey($key, $tvpik['tvpik'], "Queda $key en $locale");
            }
        }
    }
}
