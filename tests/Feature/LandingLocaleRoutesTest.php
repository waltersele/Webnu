<?php

namespace Tests\Feature;

use App\Support\LandingLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Portada multidioma: español en «/», cada idioma en su carpeta, detección desde «/». */
class LandingLocaleRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_idioma_de_navegador_la_portada_es_espanol(): void
    {
        // Googlebot no envía Accept-Language.
        $this->withHeaders(['Accept-Language' => ''])->get('/')
            ->assertOk()
            ->assertSee('<html class="scroll-smooth" lang="es">', false)
            ->assertSee('<link rel="canonical" href="' . url('/') . '"/>', false)
            ->assertHeader('Vary', 'Accept-Language, Cookie');
    }

    public function test_un_navegador_en_espanol_se_queda_en_la_portada(): void
    {
        $this->withHeader('Accept-Language', 'es-ES,es;q=0.9,en;q=0.8')->get('/')->assertOk()
            ->assertSee('<html class="scroll-smooth" lang="es">', false);
    }

    public function test_detecta_el_idioma_del_navegador_y_redirige_a_su_carpeta(): void
    {
        $this->withHeader('Accept-Language', 'de-AT,de;q=0.9')->get('/')->assertRedirect(url('/de'));
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/?utm_source=x')->assertRedirect(url('/fr?utm_source=x'));
        $this->withHeader('Accept-Language', 'ca-ES,ca;q=0.9,es;q=0.8')->get('/')->assertRedirect(url('/ca'));
    }

    public function test_un_idioma_no_soportado_va_a_ingles(): void
    {
        $this->withHeader('Accept-Language', 'nl-NL,nl;q=0.9')->get('/')->assertRedirect(url('/en'));
    }

    public function test_la_eleccion_guardada_manda_sobre_el_navegador(): void
    {
        $this->withHeader('Accept-Language', 'de-DE')->withCookie(LandingLocale::cookieName(), 'es')
            ->get('/')->assertOk()->assertSee('lang="es"', false);
        $this->withHeader('Accept-Language', 'es-ES')->withCookie(LandingLocale::cookieName(), 'it')
            ->get('/')->assertRedirect(url('/it'));
    }

    public function test_cada_carpeta_sirve_su_idioma_con_hreflang_completo(): void
    {
        foreach (LandingLocale::prefixed() as $locale) {
            $html = $this->withHeader('Accept-Language', 'es-ES')->get('/' . $locale)
                ->assertOk()
                ->assertCookie(LandingLocale::cookieName(), $locale)
                ->assertSee('<html class="scroll-smooth" lang="' . $locale . '">', false)
                ->assertSee('<link rel="canonical" href="' . url('/' . $locale) . '"/>', false)
                ->getContent();

            $this->assertStringContainsString('hreflang="es" href="' . url('/') . '"', $html);
            foreach (LandingLocale::prefixed() as $other) {
                $this->assertStringContainsString('hreflang="' . $other . '" href="' . url('/' . $other) . '"', $html);
            }
            $this->assertStringContainsString('hreflang="x-default" href="' . url('/') . '"', $html);
            $this->assertStringNotContainsString('rel="alternate" hreflang="' . $locale . '" href="' . url('/') . '?lang=', $html);
        }
    }

    public function test_las_direcciones_antiguas_redirigen(): void
    {
        $this->get('/?lang=fr')->assertStatus(301)->assertRedirect(url('/fr'));
        $this->get('/?lang=en&utm_source=x')->assertStatus(301)->assertRedirect(url('/en?utm_source=x'));
        $this->get('/es')->assertStatus(301)->assertRedirect('/');
    }

    public function test_elegir_espanol_guarda_la_eleccion(): void
    {
        $this->withHeader('Accept-Language', 'en-US')->get('/?lang=es')
            ->assertStatus(302)->assertRedirect(url('/'))
            ->assertCookie(LandingLocale::cookieName(), 'es');
    }

    public function test_el_selector_de_idioma_usa_las_carpetas(): void
    {
        $html = $this->get('/fr')->getContent();
        $this->assertStringContainsString('href="' . url('/?lang=es') . '"', $html);
        $this->assertStringContainsString('href="' . url('/de') . '"', $html);
    }

    public function test_el_sitemap_incluye_la_portada_en_cada_idioma(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (LandingLocale::prefixed() as $locale) {
            $this->assertStringContainsString('<loc>' . rtrim(config('app.url'), '/') . '/' . $locale . '</loc>', $xml);
        }
    }

    public function test_una_carta_antigua_con_slug_de_idioma_sigue_funcionando(): void
    {
        $this->assertFalse(app(\App\Services\CompanySlugService::class)->isReserved('xx'));
        $this->assertTrue(app(\App\Services\CompanySlugService::class)->isReserved('fr'));
    }
}
