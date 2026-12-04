<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Las secciones de Ajustes también están en el menú del avatar, y cada enlace abre su pestaña. */
class SettingsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_del_avatar_lleva_a_cada_pestana_de_ajustes(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now(), 'plan' => 'free', 'stripe_id' => null]);
        Company::create(['name' => 'Bar', 'slug' => 'bar-' . $user->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        $html = $this->actingAs($user)->get(route('admin.settings'))->assertOk()->getContent();

        foreach (['perfil', 'facturacion', 'plan', 'app'] as $tab) {
            $this->assertStringContainsString('href="' . e(route('admin.settings', ['tab' => $tab])) . '"', $html);

            $page = $this->actingAs($user)->get(route('admin.settings', ['tab' => $tab]))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/id="wn-settings-tab-' . $tab . '"[^>]*\n?[^>]*/', $page);
            $this->assertStringContainsString('id="wn-settings-pane-' . $tab . '"', $page);
            $this->assertMatchesRegularExpression('/class="tab-pane fade show active"\s*id="wn-settings-pane-' . $tab . '"/', $page);
        }
    }
}
