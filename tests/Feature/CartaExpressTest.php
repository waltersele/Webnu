<?php

namespace Tests\Feature;

use App\MenuPreRegistration;
use App\Services\CartaExpress\PublicUrlGuard;
use App\Services\MenuScan\GeminiMenuScanProvider;
use App\Services\MenuScan\MenuScanResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartaExpressTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://bar-la-plaza.es';

    protected function setUp(): void
    {
        parent::setUp();
        config(['menu_scan.gemini.api_key' => 'AIzaTest123456']);

        // Sin DNS en los tests: solo se permite la web de prueba.
        $this->app->instance(PublicUrlGuard::class, new class extends PublicUrlGuard {
            public function allows(string $url): bool
            {
                return str_starts_with($url, 'https://bar-la-plaza.es');
            }
        });
    }

    /** @param list<array<string, string>> $results */
    private function geminiSearchResponse(array $results): array
    {
        return [
            'candidates' => [[
                'content' => ['parts' => [['text' => "```json\n" . json_encode(['results' => $results]) . "\n```"]]],
                'groundingMetadata' => ['searchEntryPoint' => ['renderedContent' => '<div class="google-chips">Bar La Plaza</div>']],
            ]],
        ];
    }

    /** @param array<string, mixed> $site URL => [cuerpo, content-type] */
    private function fake(array $results, array $site = []): void
    {
        Http::fake(function (Request $request) use ($results, $site) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return Http::response($this->geminiSearchResponse($results));
            }
            foreach ($site as $url => [$body, $type]) {
                if ($request->url() === $url) {
                    return Http::response($body, 200, ['Content-Type' => $type]);
                }
            }

            return Http::response('', 404);
        });
    }

    private function place(array $overrides = []): array
    {
        return array_merge(['name' => 'Bar La Plaza', 'address' => 'Plaza Mayor 1, Málaga', 'city' => 'Málaga', 'website' => self::SITE . '/'], $overrides);
    }

    private function sections(): MenuScanResult
    {
        return MenuScanResult::fromSections([
            ['name' => 'Tapas', 'products' => [
                ['name' => 'Croquetas', 'price_unit' => '7,90', 'allergens' => []],
                ['name' => 'Ensaladilla', 'price_unit' => '6,00', 'allergens' => []],
            ]],
        ], 'gemini');
    }

    private function searchAndGetId(): string
    {
        return $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'city' => 'Málaga'])
            ->assertOk()->json('results.0.id');
    }

    public function test_page_is_noindex_and_shows_fallback_without_gemini(): void
    {
        config(['menu_scan.gemini.api_key' => '']);

        $this->get('/tu-carta-gratis')
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('no está disponible')
            ->assertDontSee('data-carta-express', false);
    }

    public function test_page_shows_form_with_gemini(): void
    {
        $this->get('/tu-carta-gratis')->assertOk()->assertSee('data-carta-express', false);
    }

    public function test_search_uses_gemini_with_google_search_and_returns_places(): void
    {
        $this->fake([
            $this->place(),
            $this->place(['name' => 'Bar La Plaza 2', 'website' => 'https://www.tripadvisor.es/Restaurant-x']),
        ]);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'city' => 'Málaga'])
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.website_host', 'bar-la-plaza.es')
            // Un directorio no cuenta como web del local.
            ->assertJsonPath('results.1.website', null)
            ->assertJsonPath('attribution_html', '<div class="google-chips">Bar La Plaza</div>');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'generativelanguage.googleapis.com')
            && isset($r->data()['tools'][0]['google_search']));
    }

    public function test_search_cards_have_the_photo_from_the_website_and_a_maps_link(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html><head><meta property="og:image" content="/img/fachada.jpg"></head><body>Bar</body></html>', 'text/html'],
        ]);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'city' => 'Málaga'])
            ->assertOk()
            ->assertJsonPath('results.0.image', self::SITE . '/img/fachada.jpg')
            ->assertJsonPath('results.0.maps_url', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Bar La Plaza Plaza Mayor 1, Málaga'));
    }

    public function test_build_reads_menu_page_text_from_the_website(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html><body><a href="/carta">Nuestra carta</a></body></html>', 'text/html; charset=utf-8'],
            self::SITE . '/carta' => ['<html><body><h2>Tapas</h2><p>Croquetas 7,90 €</p><p>Ensaladilla 6,00 €</p><p>Bravas 5,50 €</p><p>Pulpo 16,00 €</p>' . str_repeat('<p>Plato de la casa elaborado al momento</p>', 6) . '</body></html>', 'text/html'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldReceive('scanText')->once()->withArgs(fn ($text) => str_contains($text, 'Croquetas 7,90 €'))->andReturn($this->sections());
        });

        $response = $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('source', 'website_html')
            ->assertJsonPath('menu_url', self::SITE . '/carta')
            ->assertJsonPath('products', 2);

        $this->assertStringContainsString('/pre-alta/', $response->json('public_url'));
        $this->assertStringContainsString('/activar/', $response->json('claim_url'));
        $registration = MenuPreRegistration::firstOrFail();
        $this->assertSame('website_html', $registration->source_meta['menu_source']);
        $this->assertSame('gemini_google_search', $registration->source_meta['found_with']);
    }

    public function test_build_prefers_the_menu_pdf(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html><body><a href="/docs/carta.pdf">Ver la carta (PDF)</a></body></html>', 'text/html'],
            self::SITE . '/docs/carta.pdf' => ['%PDF-1.4 carta', 'application/pdf'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldReceive('scan')->once()->andReturn($this->sections());
            $mock->shouldNotReceive('scanText');
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('source', 'website_pdf')
            ->assertJsonPath('menu_url', self::SITE . '/docs/carta.pdf');
    }

    public function test_build_reads_menu_photos_when_there_is_no_text_or_pdf(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html><body><img src="/img/carta-1.jpg" alt="Nuestra carta"><img src="/img/logo.png" alt="logo"></body></html>', 'text/html'],
            self::SITE . '/img/carta-1.jpg' => ['jpeg-bytes', 'image/jpeg'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldReceive('scan')->once()->withArgs(fn ($paths) => count($paths) === 1)->andReturn($this->sections());
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('source', 'website_images');
    }

    public function test_without_website_or_menu_returns_no_menu(): void
    {
        $this->fake([$this->place(['website' => ''])]);
        $this->mock(GeminiMenuScanProvider::class, fn ($mock) => $mock->shouldNotReceive('scan', 'scanText'));

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'no_menu');

        $this->assertSame(0, MenuPreRegistration::count());
    }

    public function test_build_rejects_invalid_or_expired_ids(): void
    {
        $this->postJson('/tu-carta-gratis/crear', ['id' => '../etc'])->assertStatus(422);
        $this->postJson('/tu-carta-gratis/crear', ['id' => str_repeat('a', 20)])->assertStatus(422);
    }

    public function test_search_fails_gracefully_without_gemini(): void
    {
        config(['menu_scan.gemini.api_key' => '']);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar'])->assertStatus(503);
    }

    public function test_redirects_are_followed_only_to_allowed_urls(): void
    {
        // /inicio redirige a la carta (permitido); la carta redirige a una IP interna (bloqueado).
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return Http::response($this->geminiSearchResponse([$this->place(['website' => self::SITE . '/inicio'])]));
            }

            return match ($request->url()) {
                self::SITE . '/inicio' => Http::response('', 301, ['Location' => '/carta']),
                self::SITE . '/carta' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data']),
                default => Http::response('no', 404),
            };
        });
        $this->mock(GeminiMenuScanProvider::class, fn ($mock) => $mock->shouldNotReceive('scan', 'scanText'));

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'no_menu');

        Http::assertSent(fn (Request $r) => $r->url() === self::SITE . '/carta');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '169.254.169.254'));
    }

    public function test_url_guard_blocks_private_and_non_http_urls(): void
    {
        $guard = new PublicUrlGuard;

        $this->assertFalse($guard->allows('http://127.0.0.1/carta.pdf'));
        $this->assertFalse($guard->allows('http://10.0.0.5/carta'));
        $this->assertFalse($guard->allows('file:///etc/passwd'));
        $this->assertFalse($guard->allows('http://localhost/carta.pdf'));
        $this->assertTrue($guard->allows('https://8.8.8.8/'));
    }

    private function cartaAndMenus(): MenuScanResult
    {
        return MenuScanResult::fromSections([
            ['name' => 'Tapas', 'products' => [['name' => 'Croquetas', 'price_unit' => '7,90', 'allergens' => []]]],
        ], 'gemini', false, [
            ['name' => 'Menú Pimpi', 'price' => '50', 'includes' => 'Bebida', 'sections' => [
                ['name' => 'Entrantes', 'items' => ['Ensaladilla', 'Berenjenas']],
                ['name' => 'Principal', 'items' => ['Rabo de toro']],
            ]],
        ]);
    }

    public function test_build_reads_carta_and_group_menus_from_several_pages_and_keeps_them_apart(): void
    {
        $prices = fn (string $dish, string $price) => str_repeat("<p>{$dish} {$price} €</p>", 4) . str_repeat('<p>Elaborado al momento con producto de temporada</p>', 5);
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html lang="es"><body><a href="/carta">Carta</a><a href="/menus-grupos">Menús para grupos</a></body></html>', 'text/html'],
            self::SITE . '/carta' => ['<html lang="es"><body>' . $prices('Croquetas', '7,90') . '</body></html>', 'text/html'],
            self::SITE . '/menus-grupos' => ['<html lang="es"><body><h2>Menú Pimpi 50 €</h2>' . $prices('Menú', '50') . '</body></html>', 'text/html'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            // Una sola lectura con las dos páginas juntas.
            $mock->shouldReceive('scanText')->once()
                ->withArgs(fn ($text) => str_contains($text, 'Croquetas 7,90 €') && str_contains($text, 'Menú Pimpi 50 €'))
                ->andReturn($this->cartaAndMenus());
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('products', 4)
            ->assertJsonPath('menus', 1);

        $json = MenuPreRegistration::firstOrFail()->menu_json;
        $this->assertSame('7,90', $json['sections'][0]['products'][0]['price_unit']);
        $this->assertSame('50,00', $json['menus'][0]['price']);
        $this->assertSame(['Ensaladilla', 'Berenjenas'], $json['menus'][0]['sections'][0]['items']);

        $this->get('/pre-alta/' . MenuPreRegistration::firstOrFail()->public_slug)
            ->assertOk()
            ->assertSeeInOrder(['Carta', 'Croquetas', '7,90 €', 'Menús', 'Menú Pimpi', '50,00 €', 'Entrantes', 'Ensaladilla']);
    }

    public function test_build_works_with_only_set_price_menus(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html><body><a href="/menu-del-dia">Menú del día</a></body></html>', 'text/html'],
            self::SITE . '/menu-del-dia' => ['<html><body>' . str_repeat('<p>Menú del día 15,00 €</p>', 4) . str_repeat('<p>Primeros y segundos a elegir</p>', 6) . '</body></html>', 'text/html'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldReceive('scanText')->once()->andReturn(MenuScanResult::fromSections([], 'gemini', false, [
                ['name' => 'Menú del día', 'price' => '15,00', 'sections' => [['name' => 'Primeros', 'items' => ['Salmorejo']]]],
            ]));
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('products', 1)
            ->assertJsonPath('menus', 1);
    }

    public function test_reads_the_spanish_version_and_skips_other_languages(): void
    {
        $this->fake([$this->place(['website' => self::SITE . '/en/'])], [
            self::SITE . '/en/' => ['<html lang="en"><head><link rel="alternate" hreflang="es" href="https://bar-la-plaza.es/es/"></head><body><a href="/en/menu">Our menu</a></body></html>', 'text/html'],
            self::SITE . '/es/' => ['<html lang="es"><body><a href="/es/carta">Carta</a><a href="/en/menu" hreflang="en">English menu</a><a href="/docs/carta-en.pdf">Menu (English PDF)</a></body></html>', 'text/html'],
            self::SITE . '/es/carta' => ['<html lang="es"><body>' . str_repeat('<p>Croquetas 7,90 €</p>', 4) . str_repeat('<p>Plato de la casa elaborado al momento</p>', 6) . '</body></html>', 'text/html'],
        ]);
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldNotReceive('scan');
            $mock->shouldReceive('scanText')->once()->andReturn($this->sections());
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('menu_url', self::SITE . '/es/carta');

        Http::assertSent(fn (Request $r) => $r->url() === self::SITE . '/es/' && str_starts_with($r->header('Accept-Language')[0] ?? '', 'es-ES'));
        Http::assertNotSent(fn (Request $r) => $r->url() === self::SITE . '/en/menu');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'carta-en.pdf'));
    }

    public function test_group_menu_pdfs_become_menus_and_an_external_carta_app_is_reported(): void
    {
        $this->fake([$this->place()], [
            self::SITE . '/' => ['<html lang="es"><body><a href="https://www.app-de-cartas.example/wal/B107/" title="Ver carta">Ver Carta</a><a href="/cartas/">Cartas</a></body></html>', 'text/html'],
            self::SITE . '/cartas/' => ['<html lang="es"><body>'
                . '<a href="/docs/MENUS-GRUPOS_2026_ES.pdf">Menús de grupo</a><a href="/docs/MENUS-GRUPOS_2026_EN_compressed.pdf">Group menus</a>'
                . '<a href="/docs/MENUS-NAVIDAD_2026_ES.pdf">Menús de Navidad</a></body></html>', 'text/html'],
            self::SITE . '/docs/MENUS-GRUPOS_2026_ES.pdf' => ['%PDF-1.4 grupos', 'application/pdf'],
            self::SITE . '/docs/MENUS-NAVIDAD_2026_ES.pdf' => ['%PDF-1.4 navidad', 'application/pdf'],
        ]);
        $menu = fn (string $name, string $price) => ['name' => $name, 'price' => $price, 'sections' => [['name' => 'Entrantes', 'items' => ['Ensaladilla']]]];
        $this->mock(GeminiMenuScanProvider::class, function ($mock) use ($menu) {
            $mock->shouldReceive('scan')->twice()->andReturn(
                MenuScanResult::fromSections([], 'gemini', false, [$menu('Menú Pimpi', '50'), $menu('Menú Málaga', '55')]),
                MenuScanResult::fromSections([], 'gemini', false, [$menu('Menú Navidad', '70')]),
            );
            $mock->shouldNotReceive('scanText');
        });

        $this->postJson('/tu-carta-gratis/crear', ['id' => $this->searchAndGetId()])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('menus', 3)
            ->assertJsonPath('carta_found', false)
            ->assertJsonPath('external_menu_url', 'https://www.app-de-cartas.example/wal/B107/');

        $json = MenuPreRegistration::firstOrFail()->menu_json;
        $this->assertSame([], $json['sections']);
        $this->assertSame(['50,00', '55,00', '70,00'], array_column($json['menus'], 'price'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '_EN_'));
    }

    public function test_too_many_searches_get_a_spanish_message(): void
    {
        $this->fake([$this->place()]);
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza'])->assertOk();
        }

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Has hecho muchas búsquedas seguidas. Espera un minuto y vuelve a intentarlo.');
    }

    public function test_captcha_is_required_once_when_turnstile_is_configured(): void
    {
        \App\PlatformSetting::setValue('turnstile_site_key', '0x4AAAAtest');
        \App\PlatformSetting::setValue('turnstile_secret', '0x4AAAAsecret');
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'challenges.cloudflare.com')) {
                return Http::response(['success' => $request->data()['response'] === 'token-bueno']);
            }

            return Http::response($this->geminiSearchResponse([$this->place()]));
        });

        $this->get('/tu-carta-gratis')->assertSee('data-sitekey="0x4AAAAtest"', false);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza'])
            ->assertStatus(422)->assertJsonPath('captcha', true);
        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'captcha' => 'token-malo'])
            ->assertStatus(422);
        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'captcha' => 'token-bueno'])
            ->assertOk();
        // Ya verificado: en la misma sesión no se vuelve a pedir.
        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'city' => 'Málaga'])->assertOk();
    }

    public function test_without_turnstile_keys_no_captcha_is_asked(): void
    {
        $this->fake([$this->place()]);
        $this->get('/tu-carta-gratis')->assertDontSee('challenges.cloudflare.com/turnstile', false);
        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza'])->assertOk();
    }
}
