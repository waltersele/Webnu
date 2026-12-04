<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Con plan de pago la carta pública no lleva marca de Webnu: ni la insignia «by Webnu»,
 * ni «© Webnu» en el pie, ni el logo de Webnu en la carta subida en PDF.
 */
class PaidPlanNoWebnuBrandingTest extends TestCase
{
    use RefreshDatabase;

    private function company(string $plan, array $attrs = []): Company
    {
        $user = User::factory()->create(['plan' => $plan, 'stripe_id' => null, 'trial_ends_at' => null, 'onboarding_completed_at' => now()]);

        return Company::create(array_merge([
            'name' => 'Bar Prueba', 'slug' => 'bar-prueba-' . $user->id, 'template' => 'pasion',
            'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id,
        ], $attrs));
    }

    public function test_free_lleva_la_insignia(): void
    {
        $company = $this->company('free');

        $this->get('/' . $company->slug)->assertOk()->assertSee('by Webnu');
    }

    public function test_pro_no_lleva_marca_webnu_en_el_pie(): void
    {
        // «catalogo» usa el pie moderno (es la plantilla de Go Kalean).
        $company = $this->company('pro', ['template' => 'catalogo']);

        $this->get('/' . $company->slug)->assertOk()
            ->assertDontSee('by Webnu')
            ->assertDontSee('© Webnu')
            ->assertSee('© ' . now()->year . ' Bar Prueba');
    }

    public function test_carta_pdf_de_pro_no_lleva_el_logo_de_webnu(): void
    {
        $company = $this->company('pro', ['menu_type' => 2, 'menu_type_2_pdf' => 'carta.pdf']);

        $this->get('/' . $company->slug)->assertOk()->assertDontSee('alt="Webnu"', false);
    }

    public function test_carta_pdf_de_free_si_lleva_el_logo_de_webnu(): void
    {
        $company = $this->company('free', ['menu_type' => 2, 'menu_type_2_pdf' => 'carta.pdf']);

        $this->get('/' . $company->slug)->assertOk()->assertSee('alt="Webnu"', false);
    }

    public function test_pagina_de_reservar_de_pro_no_enlaza_a_webnu(): void
    {
        $company = $this->company('pro', ['reservation' => true]);

        $this->get('/' . $company->slug . '/reservar')->assertOk()->assertDontSee('href="https://webnu.es"', false);
    }

    public function test_pagina_de_reservar_de_free_si_enlaza_a_webnu(): void
    {
        $company = $this->company('free', ['reservation' => true]);

        $this->get('/' . $company->slug . '/reservar')->assertOk()->assertSee('href="https://webnu.es"', false);
    }
}
