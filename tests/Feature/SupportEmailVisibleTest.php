<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** El email de soporte (Ajustes → Contacto, hello@webnu.es por defecto) se ve en el panel del cliente. */
class SupportEmailVisibleTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_panel_shows_the_support_email(): void
    {
        $user = User::create([
            'name' => 'Dueño',
            'email' => 'owner@test.com',
            'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
            'trial_ends_at' => now()->addDays(10),
        ]);
        $company = Company::create([
            'name' => 'Bar Test',
            'slug' => 'bar-test',
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->withSession(['company_id' => $company->id])
            ->get(route('admin.companies.edit', $company))
            ->assertOk()
            ->assertSee('mailto:hello@webnu.es', false)
            ->assertSee('Soporte');
    }
}
