<?php

namespace Tests\Feature;

use App\Company;
use App\Http\Controllers\Admin\SectionsController;
use App\Product;
use App\Section;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Último paso del onboarding: lo que incluye Pro. Después: primer plato con foto o vídeo. */
class OnboardingProAndFirstDishTest extends TestCase
{
    use \Tests\Concerns\PassesTwoFactor;
    use RefreshDatabase;

    private function user(bool $trial, bool $onboarded = true): User
    {
        $u = User::factory()->create([
            'plan' => 'free',
            'trial_ends_at' => $trial ? now()->addDays(10) : null,
            'onboarding_step' => $onboarded ? 6 : 5,
            'onboarding_completed_at' => $onboarded ? now() : null,
            'slug' => 'cuenta-' . uniqid(),
        ]);
        Company::create(['name' => 'Bar Pepe', 'slug' => 'bar-pepe-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $u->id]);

        return $u;
    }

    /** Panel con la carta seleccionada (cookie selected_company). */
    private function panel(User $u)
    {
        return $this->actingAs($u)->withCookie('selected_company', (string) $u->companies()->first()->id);
    }

    private function section(User $u): Section
    {
        return Section::create(['name' => 'Entrantes', 'order' => 1, 'enabled' => true, 'company_id' => $u->companies()->first()->id]);
    }

    private function product(Section $s, array $extra = []): Product
    {
        return Product::create(array_merge(['name' => 'Croquetas', 'description' => null, 'price_unit' => '8,00', 'price_portion' => null, 'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $s->id], $extra));
    }

    public function test_ultimo_paso_cuenta_lo_que_incluye_la_prueba_de_pro(): void
    {
        $u = $this->user(true, false);

        $this->actingAs($u)->get(route('admin.onboarding', ['step' => 6]))->assertOk()
            ->assertSee('data-wn-onb-pro', false)
            ->assertSeeText('Durante tu prueba de Pro')
            ->assertSeeText('Asistente IA')
            ->assertSeeText('Vídeo en tus platos');
    }

    public function test_en_gratis_sin_prueba_no_sale(): void
    {
        $u = $this->user(false, false);

        $this->actingAs($u)->get(route('admin.onboarding', ['step' => 6]))->assertOk()
            ->assertDontSee('data-wn-onb-pro', false);
    }

    public function test_tras_publicar_invita_al_primer_plato(): void
    {
        $u = $this->user(true);

        // Sin secciones: primero crear una sección.
        $this->panel($u)->get(route('admin.sections.index'))->assertOk()
            ->assertSee('data-wn-first-dish', false)
            ->assertSeeText('tu primer plato con foto o vídeo')
            ->assertSeeText('Tu prueba de Pro incluye vídeo')
            ->assertSeeText('Crear sección');

        // Con sección vacía: añadir plato en esa sección.
        $s = $this->section($u);
        $this->panel($u)->get(route('admin.sections.index'))
            ->assertSee('section-id="' . $s->id . '"', false)
            ->assertSeeText('Añadir plato');

        // Con platos sin foto: ir a ponerle foto o vídeo.
        $p = $this->product($s);
        $this->panel($u)->get(route('admin.sections.index'))
            ->assertSee(route('admin.products.edit', $p), false);

        // En cuanto un plato tiene foto, desaparece.
        $p->update(['image' => 'products/croquetas.jpg']);
        $this->panel($u)->get(route('admin.sections.index'))->assertOk()->assertDontSee('data-wn-first-dish', false);
    }

    public function test_un_plato_con_video_tambien_lo_quita(): void
    {
        $u = $this->user(true);
        $this->product($this->section($u), ['video' => 'products/croquetas.mp4']);

        $this->panel($u)->get(route('admin.sections.index'))->assertOk()->assertDontSee('data-wn-first-dish', false);
    }

    public function test_sin_video_en_el_plan_invita_a_pro_y_se_puede_cerrar(): void
    {
        $u = $this->user(false);

        $this->panel($u)->get(route('admin.sections.index'))
            ->assertSeeText('Con Pro también puedes añadir un vídeo');

        $this->actingAs($u)->post(route('admin.sections.first-dish.dismiss'))
            ->assertRedirect()->assertCookie(SectionsController::FIRST_DISH_COOKIE);

        $this->panel($u)->withCookie(SectionsController::FIRST_DISH_COOKIE, '1')
            ->get(route('admin.sections.index'))->assertOk()->assertDontSee('data-wn-first-dish', false);
    }
}
