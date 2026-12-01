<?php

namespace Tests\Feature;

use App\Services\CompanySlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_landing_responde_con_su_titulo_faq_y_registro(): void
    {
        foreach (config('seo_landings') as $slug => $page) {
            $this->get('/' . $slug)
                ->assertOk()
                ->assertSee($page['h1'])
                ->assertSee('<title>' . e($page['title']) . '</title>', false)
                ->assertSee('"@type":"FAQPage"', false)
                ->assertSee('utm_campaign=' . $slug, false);
        }
    }

    public function test_el_sitemap_incluye_las_landings(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (array_keys(config('seo_landings')) as $slug) {
            $this->assertStringContainsString(url('/' . $slug) . '<', $xml);
        }
    }

    public function test_ninguna_carta_puede_usar_el_nombre_de_una_landing(): void
    {
        $slugs = app(CompanySlugService::class);

        foreach (array_keys(config('seo_landings')) as $slug) {
            $this->assertTrue($slugs->isReserved($slug), "Falta reservar {$slug}");
        }
    }
}
