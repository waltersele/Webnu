<?php

namespace Tests\Feature;

use App\Company;
use App\Product;
use App\Section;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El vídeo se prepara en el móvil antes de subirlo: el script va en las dos páginas donde se sube. */
class VideoShrinkScriptTest extends TestCase
{
    use \Tests\Concerns\PassesTwoFactor;
    use RefreshDatabase;

    public function test_mi_carta_y_editar_plato_cargan_el_script_con_los_limites(): void
    {
        config(['product_media.max_video_seconds' => 20, 'product_media.max_video_kb' => 15360]);
        $u = User::factory()->create(['trial_ends_at' => now()->addDays(5), 'onboarding_completed_at' => now(), 'slug' => 'c-' . uniqid()]);
        $c = Company::create(['name' => 'Bar', 'slug' => 'bar-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $u->id]);
        $s = Section::create(['name' => 'Entrantes', 'order' => 1, 'enabled' => true, 'company_id' => $c->id]);
        $p = Product::create(['name' => 'Croquetas', 'price_unit' => '8,00', 'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $s->id]);

        foreach ([route('admin.sections.index'), route('admin.products.edit', $p)] as $url) {
            $html = $this->actingAs($u)->withCookie('selected_company', (string) $c->id)->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('js/webnu-video-shrink.js', $html);
            $this->assertStringContainsString('maxSeconds: 20, maxKb: 15360', $html);
            $this->assertLessThan(strpos($html, 'adminlte/js/product-media.js'), strpos($html, 'js/webnu-video-shrink.js'));
        }

        $this->assertFileExists(public_path('js/webnu-video-shrink.js'));
    }
}
