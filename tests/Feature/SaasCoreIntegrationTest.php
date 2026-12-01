<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Colorful\Saas\Contracts\Billable as SaasBillable;
use Colorful\Saas\Contracts\HasSaasAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\PassesTwoFactor;
use Tests\TestCase;

class SaasCoreIntegrationTest extends TestCase
{
    use PassesTwoFactor;
    use RefreshDatabase;

    private function superAdmin(): User
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);

        return User::create([
            'name' => 'Super',
            'email' => 'super@test.com',
            'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
        ]);
    }

    public function test_user_implementa_los_contratos_del_core(): void
    {
        $user = User::factory()->create([
            'stripe_id' => 'cus_123',
            'legal_name' => 'Bar Pepe SL',
            'tax_id' => 'B12345678',
            'billing_address' => 'Calle Mayor 1',
            'billing_postal_code' => '28001',
            'billing_city' => 'Madrid',
            'billing_country' => 'ES',
        ]);

        $this->assertInstanceOf(HasSaasAccount::class, $user);
        $this->assertInstanceOf(SaasBillable::class, $user);
        $this->assertSame($user->id, $user->saasAccountId());
        $this->assertSame('cus_123', $user->stripeCustomerId());
        $this->assertSame($user->email, $user->billingEmail());
        $this->assertSame([
            'legal_name' => 'Bar Pepe SL',
            'tax_id' => 'B12345678',
            'country' => 'ES',
            'address' => 'Calle Mayor 1, 28001 Madrid',
        ], $user->taxProfile());
    }

    public function test_sin_cliente_stripe_devuelve_null(): void
    {
        $this->assertNull(User::factory()->create(['stripe_id' => null])->stripeCustomerId());
    }

    public function test_health_del_core_responde(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonStructure(['status', 'version']);
    }

    public function test_superadmin_sin_2fa_va_a_configurarlo(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->get('/panel')
            ->assertRedirect();

        $this->actingAs($admin)
            ->get('/panel/two-factor')
            ->assertOk();
    }

    public function test_menu_del_panel_con_los_grupos_de_webnu(): void
    {
        $admin = $this->superAdmin();
        $twoFactor = app(\Colorful\Saas\Modules\Admin\Support\TwoFactorAuthentication::class);
        $setup = $twoFactor->beginSetup($admin);
        $twoFactor->confirm($admin, app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($setup['secret']));
        $admin->refresh();

        $html = $this->actingAs($admin)
            ->withSession(['saas.2fa.passed' => (string) $admin->getKey()])
            ->get('/panel')
            ->assertOk()
            ->getContent();

        preg_match_all('/class="fi-sidebar-group-label"[^>]*>\s*(.*?)\s*</s', $html, $m);
        $groups = $m[1];

        // Webnu va arriba; Blog, junto a Contenido y SEO, antes de Configuración.
        $this->assertSame('Webnu', $groups[0] ?? null);
        $this->assertContains('Blog', $groups);
        $this->assertLessThan(array_search('Configuración', $groups, true), array_search('Blog', $groups, true));
    }

    public function test_cliente_no_entra_al_panel_del_core(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($user)->get('/panel/users')->assertForbidden();
    }

    public function test_superadmin_por_rol_de_webnu(): void
    {
        $this->seed(\Database\Seeders\PlatformRolesSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $checker = config('saas.super_admin');
        $this->assertTrue((new $checker())($user));
        $this->assertFalse((new $checker())(User::factory()->create()));
    }

    public function test_las_tablas_de_permisos_de_webnu_no_se_duplican(): void
    {
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('model_has_roles'));
        $this->assertFalse(Schema::hasTable('saas_roles'));
        $this->assertTrue(Schema::hasColumn('users', 'two_factor_secret'));
    }

    public function test_crear_seccion_redirige_al_listado(): void
    {
        $user = $this->passTwoFactor($this->superAdmin());
        Company::create([
            'name' => 'Carta', 'slug' => 'carta-' . $user->id, 'template' => 'pasion',
            'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('admin.sections.create'))
            ->assertRedirect(route('admin.sections.index'));
    }

    public function test_webnu_amplia_usuarios_del_core_por_configuracion(): void
    {
        $extensions = \Colorful\Saas\Filament\Extensions\ResourceExtensions::for(\Colorful\Saas\Filament\Resources\UserResource::class);

        $this->assertCount(1, $extensions);
        $this->assertInstanceOf(\App\Saas\Panel\WebnuUserExtension::class, $extensions[0]);
        $this->assertSame(['suspend', 'reactivate', 'scheduleDeletion'], $extensions[0]->hiddenActions());
    }

    public function test_el_core_ve_la_suspension_de_webnu(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->isSaasSuspended());

        $user->forceFill(['suspended_at' => now()])->save();
        $this->assertTrue($user->fresh()->isSaasSuspended());
        $this->assertTrue(\Colorful\Saas\Modules\Admin\Support\UserSuspension::isSuspended($user->fresh()));
    }
}
