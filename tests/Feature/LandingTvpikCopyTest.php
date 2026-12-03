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
            $this->assertStringNotContainsString('tv-feat-card', $section, "Tarjetas flotantes en $locale");
            $this->assertStringNotContainsString('>Hero<', $section, "Pestaña «Hero» sin nombre en $locale");
        }
    }

    /** Las vistas previas de las plantillas de TV deben abrir en el navegador (UTF-8 y XML válido). */
    public function test_las_vistas_previas_de_plantillas_tv_son_svg_validos(): void
    {
        $files = glob(public_path('img/tvpik/previews/*.svg'));
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $svg = file_get_contents($file);
            $this->assertTrue(mb_check_encoding($svg, 'UTF-8'), basename($file) . ' no es UTF-8');
            $previous = libxml_use_internal_errors(true);
            $this->assertNotFalse(simplexml_load_string($svg), basename($file) . ' no es XML válido');
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        foreach (config('tvpik_templates') as $key => $template) {
            if (is_array($template) && ! empty($template['thumbnail'])) {
                $this->assertFileExists(public_path($template['thumbnail']), "Falta la vista previa de $key");
            }
        }
    }

    public function test_sin_promesa_de_ventas_ni_textos_sueltos(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $tvpik = require lang_path($locale . '/landing.php');
            foreach (['benefit_sales_title', 'benefit_sales_desc', 'stats_sales_label', 'stats_sales_value', 'pricing_link', 'live', 'feat_sync_label', 'feat_sync_value', 'feat_price_label', 'feat_mobile_label', 'feat_mobile_value'] as $key) {
                $this->assertArrayNotHasKey($key, $tvpik['tvpik'], "Queda $key en $locale");
            }
        }
    }
}
