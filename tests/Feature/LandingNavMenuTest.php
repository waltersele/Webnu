<?php

namespace Tests\Feature;

use App\Http\Controllers\AiAssistantController;
use App\Support\LandingLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * En pantallas estrechas la barra de la portada no cabe: los enlaces van en un menú desplegable.
 */
class LandingNavMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_tiene_menu_desplegable_con_todos_los_enlaces_en_los_seis_idiomas(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $html = $this->get(LandingLocale::homeUrl($locale))->assertOk()->getContent();
            $start = strpos($html, 'data-wn-menu');
            $this->assertNotFalse($start, "Sin menú desplegable en $locale");
            $menu = substr($html, $start, strpos($html, '</ul>', $start) - $start);

            $this->assertStringContainsString('aria-controls="wn-nav-menu"', $menu);
            $this->assertStringContainsString('aria-expanded="false"', $menu);
            $this->assertStringContainsString('aria-label="'.e(__('landing.nav.menu', [], $locale)).'"', $menu, "Botón sin traducir en $locale");
            foreach (['#demos-carta', '#funciones', '#reels', '#tvpik', '#process', '#pricing'] as $anchor) {
                $this->assertStringContainsString('href="'.$anchor.'"', $menu, "Falta $anchor en el menú ($locale)");
            }
        }
    }

    public function test_las_landings_tienen_menu_desplegable_con_iniciar_sesion(): void
    {
        $html = $this->get(route('carta-alergenos.show'))->assertOk()->getContent();
        $start = strpos($html, 'data-wn-menu');
        $this->assertNotFalse($start, 'Sin menú desplegable en la landing');
        $menu = substr($html, $start, strpos($html, '</ul>', $start) - $start);

        $this->assertStringContainsString('#pricing', $menu);
        $this->assertStringContainsString('href="'.route('login').'"', $menu);
    }
}
