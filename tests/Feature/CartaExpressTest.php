<?php

namespace Tests\Feature;

use App\MenuPreRegistration;
use Colorful\Saas\Contracts\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartaExpressTest extends TestCase
{
    use RefreshDatabase;

    private function configure(): void
    {
        $settings = app(PlatformSettings::class);
        $settings->put('dataforseo.login', 'api@example.com');
        $settings->put('dataforseo.password', 'secret');
    }

    /** @param list<array<string, mixed>> $items */
    private function fakeDataForSeo(array $items): void
    {
        Http::fake([
            'api.dataforseo.com/*' => Http::response([
                'status_code' => 20000,
                'tasks' => [['status_code' => 20000, 'result' => [['items' => $items]]]],
            ]),
        ]);
    }

    private function listing(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Bar La Plaza',
            'cid' => '1234567890123',
            'place_id' => 'ChIJtest',
            'address' => 'Plaza Mayor 1, 29001 Málaga',
            'address_info' => ['city' => 'Málaga', 'country_code' => 'ES'],
            'url' => null,
            'rating' => ['value' => 4.6, 'votes_count' => 320],
            'services' => [
                ['category' => 'Tapas', 'title' => 'Croquetas', 'snippet' => 'De jamón', 'price' => ['current' => 7.9]],
                ['category' => 'Tapas', 'title' => 'Ensaladilla', 'price' => ['current' => 6]],
                ['category' => 'Bebidas', 'title' => 'Caña', 'price' => null],
            ],
        ], $overrides);
    }

    public function test_page_is_noindex_and_shows_fallback_when_not_configured(): void
    {
        $this->get('/tu-carta-gratis')
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('no está disponible')
            ->assertDontSee('data-carta-express', false);
    }

    public function test_page_shows_form_when_configured(): void
    {
        $this->configure();

        $this->get('/tu-carta-gratis')->assertOk()->assertSee('data-carta-express', false);
    }

    public function test_search_returns_candidates_filtered_by_city(): void
    {
        $this->configure();
        $this->fakeDataForSeo([
            $this->listing(),
            $this->listing(['cid' => '999999', 'address' => 'Calle Sol 2, Sevilla', 'address_info' => ['city' => 'Sevilla']]),
            $this->listing(['cid' => '888888', 'work_time' => ['work_hours' => ['current_status' => 'closed_forever']]]),
        ]);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar La Plaza', 'city' => 'malaga'])
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.cid', '1234567890123')
            ->assertJsonPath('results.0.has_menu', true);
    }

    public function test_build_creates_pre_alta_from_google_business_menu(): void
    {
        $this->configure();
        $this->fakeDataForSeo([$this->listing()]);

        $response = $this->postJson('/tu-carta-gratis/crear', ['cid' => '1234567890123'])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('source', 'google_business')
            ->assertJsonPath('products', 3);

        $this->assertStringContainsString('/pre-alta/', $response->json('public_url'));
        $this->assertStringContainsString('/activar/', $response->json('claim_url'));
        $this->assertSame(1, MenuPreRegistration::count());
    }

    public function test_build_without_menu_returns_no_menu(): void
    {
        $this->configure();
        $this->fakeDataForSeo([$this->listing(['services' => []])]);

        $this->postJson('/tu-carta-gratis/crear', ['cid' => '1234567890123'])
            ->assertOk()
            ->assertJsonPath('status', 'no_menu');

        $this->assertSame(0, MenuPreRegistration::count());
    }

    public function test_build_rejects_invalid_cid(): void
    {
        $this->postJson('/tu-carta-gratis/crear', ['cid' => '../etc'])->assertStatus(422);
    }

    public function test_search_fails_gracefully_when_not_configured(): void
    {
        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'Bar'])->assertStatus(503);
    }

    public function test_ssrf_guard_blocks_private_hosts(): void
    {
        $service = app(\App\Services\CartaExpress\CartaExpressService::class);

        $this->assertFalse($service->isPublicUrl('http://127.0.0.1/carta.pdf'));
        $this->assertFalse($service->isPublicUrl('file:///etc/passwd'));
        $this->assertFalse($service->isPublicUrl('http://localhost/carta.pdf'));
    }
}
