<?php

namespace Tests\Feature;

use App\MenuPreRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AllergenMenuTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'restaurant_name' => 'Bar La Plaza',
            'dishes' => [
                ['name' => 'Croquetas de jamón', 'section' => 'Tapas', 'allergens' => ['gluten', 'lacteos', 'huevos']],
                ['name' => 'Gambas al ajillo', 'section' => 'Tapas', 'allergens' => ['crustaceos']],
                ['name' => 'Agua', 'section' => 'Bebidas', 'allergens' => []],
                ['name' => '', 'allergens' => ['soja']],
            ],
        ];
    }

    public function test_page_is_indexable_with_tool_and_faq_schema(): void
    {
        $this->get('/carta-alergenos')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="' . url('/carta-alergenos') . '"', false)
            ->assertDontSee('noindex', false)
            ->assertSee('data-allergen-tool', false)
            ->assertSee('"FAQPage"', false)
            ->assertSee('Carta de alérgenos gratis para tu bar o restaurante');
    }

    public function test_sitemap_includes_page(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/carta-alergenos'), false);
    }

    public function test_create_stores_pre_alta_with_allergens_and_returns_links(): void
    {
        $response = $this->postJson('/carta-alergenos/crear', $this->payload())
            ->assertOk()
            ->assertJsonStructure(['pdf_url', 'public_url', 'claim_url']);

        $registration = MenuPreRegistration::firstOrFail();
        $this->assertSame('carta_alergenos', $registration->source_meta['source']);
        $sections = $registration->menu_json['sections'];
        $this->assertSame(['Tapas', 'Bebidas'], array_column($sections, 'name'));
        $this->assertSame(['Gluten', 'Lácteos', 'Huevos'], $sections[0]['products'][0]['allergens']);

        $this->get($response->json('public_url'))->assertOk()->assertSee('Crustáceos')->assertSee('img/alergenos/crustaceos.svg', false);
    }

    public function test_pdf_requires_signature_and_downloads(): void
    {
        $response = $this->postJson('/carta-alergenos/crear', $this->payload())->assertOk();
        $id = MenuPreRegistration::firstOrFail()->id;

        $this->get('/carta-alergenos/pdf/' . $id)->assertStatus(403);

        $pdf = $this->get($response->json('pdf_url'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_pdf_only_for_allergen_tool_registrations(): void
    {
        $registration = MenuPreRegistration::create([
            'restaurant_name' => 'Otro',
            'menu_json' => ['sections' => []],
            'public_slug' => 'otro-slug',
            'claim_token_hash' => str_repeat('a', 64),
            'status' => MenuPreRegistration::STATUS_PENDING,
            'media_manifest' => [],
            'source_meta' => ['source' => 'carta_express'],
            'expires_at' => now()->addDays(5),
        ]);

        $this->get(URL::temporarySignedRoute('carta-alergenos.pdf', now()->addHour(), ['registration' => $registration->id]))->assertNotFound();
    }

    public function test_create_validates_input(): void
    {
        $this->postJson('/carta-alergenos/crear', ['restaurant_name' => 'Bar', 'dishes' => [['name' => 'X', 'allergens' => ['veneno']]]])->assertStatus(422);
        $this->postJson('/carta-alergenos/crear', ['restaurant_name' => 'Bar', 'dishes' => [['name' => '']]])->assertStatus(422);
        $this->assertSame(0, MenuPreRegistration::count());
    }
}
