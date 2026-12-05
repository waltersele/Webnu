<?php

namespace Tests\Feature;

use App\Company;
use App\Product;
use App\Section;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Al acabar la prueba los vídeos no se borran: dejan de verse en la carta pública hasta que vuelve a Pro. */
class VideosOnlyWithProTest extends TestCase
{
    use \Tests\Concerns\PassesTwoFactor;
    use RefreshDatabase;

    private function setUpCarta(bool $pro): array
    {
        $u = User::factory()->create([
            'plan' => 'free',
            'trial_ends_at' => $pro ? now()->addDays(5) : now()->subDay(),
            'onboarding_completed_at' => now(),
            'slug' => 'cuenta-' . uniqid(),
        ]);
        $c = Company::create(['name' => 'Bar Pepe', 'slug' => 'bar-pepe-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $u->id]);
        $s = Section::create(['name' => 'Entrantes', 'order' => 1, 'enabled' => true, 'company_id' => $c->id]);
        $p = Product::create(['name' => 'Croquetas', 'description' => null, 'price_unit' => '8,00', 'price_portion' => null, 'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $s->id, 'image' => 'products/croquetas.jpg', 'video' => 'products/croquetas-video.mp4']);

        return [$u, $c, $p];
    }

    public function test_con_pro_la_carta_ensena_el_video(): void
    {
        [, $c] = $this->setUpCarta(true);

        $this->get($c->publicUrl())->assertOk()->assertSee('croquetas-video.mp4', false);
    }

    public function test_al_acabar_la_prueba_el_video_no_se_ve_pero_sigue_guardado(): void
    {
        [, $c, $p] = $this->setUpCarta(false);

        $this->get($c->publicUrl())->assertOk()
            ->assertDontSee('croquetas-video.mp4', false)
            ->assertSee('croquetas.jpg', false)
            ->assertSee('Croquetas');

        $this->assertSame('products/croquetas-video.mp4', $p->fresh()->video);
    }

    public function test_ninguna_plantilla_ensena_el_video_sin_pro(): void
    {
        [, $c] = $this->setUpCarta(false);

        foreach (array_keys(config('company_templates.templates', [])) as $tpl) {
            $c->update(['template' => $tpl]);
            $this->get($c->publicUrl())->assertOk()->assertDontSee('croquetas-video.mp4', false);
        }
    }

    public function test_el_panel_avisa_de_los_videos_ocultos(): void
    {
        [$u, $c] = $this->setUpCarta(false);

        $this->actingAs($u)->withCookie('selected_company', (string) $c->id)
            ->get(route('admin.sections.index'))->assertOk()
            ->assertSee('data-wn-hidden-videos', false)
            ->assertSeeText('Tienes 1 plato con vídeo')
            ->assertSeeText('Recuperar mis vídeos con Pro');
    }

    public function test_con_pro_no_hay_aviso(): void
    {
        [$u, $c] = $this->setUpCarta(true);

        $this->actingAs($u)->withCookie('selected_company', (string) $c->id)
            ->get(route('admin.sections.index'))->assertOk()
            ->assertDontSee('data-wn-hidden-videos', false);
    }

    public function test_la_tv_y_la_sincronizacion_tampoco_ensenan_el_video_sin_pro(): void
    {
        [, $c] = $this->setUpCarta(false);

        $this->get('/tv/' . $c->slug . '/video')->assertOk()->assertDontSee('croquetas-video.mp4', false);

        $payload = app(\App\Services\MenuSyncService::class)->menuPayload($c->fresh());
        $this->assertStringNotContainsString('croquetas-video.mp4', json_encode($payload));
    }

    public function test_la_tv_ensena_el_video_con_pro(): void
    {
        [, $c] = $this->setUpCarta(true);

        $this->get('/tv/' . $c->slug . '/video')->assertOk()->assertSee('croquetas-video.mp4', false);
        $payload = app(\App\Services\MenuSyncService::class)->menuPayload($c->fresh());
        $this->assertStringContainsString('croquetas-video.mp4', json_encode($payload));
    }

    public function test_un_slug_que_empieza_por_demo_no_se_salta_el_limite(): void
    {
        [, $c] = $this->setUpCarta(false);
        $c->update(['slug' => 'demoledora-bar']);

        $this->get($c->fresh()->publicUrl())->assertOk()->assertDontSee('croquetas-video.mp4', false);
        $this->assertTrue(app(\App\Services\MenuService::class)->isDemoCompany(new Company(['slug' => 'demo-fuego'])));
    }
}
