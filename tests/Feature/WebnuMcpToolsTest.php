<?php

namespace Tests\Feature;

use App\Company;
use App\Mcp\AccountsSegmentTool;
use App\Mcp\GrowthSummaryTool;
use App\Mcp\MyMenusTool;
use App\User;
use Colorful\Saas\Modules\Keys\ApiKeyCatalog;
use Colorful\Saas\Modules\Mcp\McpPrincipal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class WebnuMcpToolsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);

        return User::create(['name' => 'Super', 'email' => 'super@test.com', 'password' => Hash::make('x'), 'onboarding_completed_at' => now()]);
    }

    private function owner(string $email, bool $published = true): User
    {
        $u = User::factory()->create(['email' => $email, 'trial_ends_at' => now()->addDays(3)]);
        Company::create(['name' => 'Bar ' . $email, 'slug' => 'bar-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => $published, 'user_id' => $u->id]);

        return $u;
    }

    public function test_herramientas_registradas_en_el_mcp(): void
    {
        $this->assertSame([GrowthSummaryTool::class, AccountsSegmentTool::class, MyMenusTool::class], array_slice(config('saas.mcp.tools'), 0, 3));
        $this->assertContains(\App\Mcp\ProposeProductUpdateTool::class, config('saas.mcp.tools'));
        $this->assertTrue(config('saas.modules.mcp'));
        $this->assertTrue(config('saas.modules.keys'));
    }

    public function test_resumen_de_crecimiento_para_superadmin(): void
    {
        $this->owner('a@test.com');
        $out = (new GrowthSummaryTool())->call(['days' => 30], McpPrincipal::for($this->admin(), null, ['mcp:read']));

        $this->assertArrayHasKey('billing', $out);
        $this->assertArrayHasKey('funnel', $out);
        $this->assertGreaterThanOrEqual(1, $out['billing']['total_users']);
    }

    public function test_un_cliente_no_ve_las_herramientas_de_plataforma(): void
    {
        $owner = $this->owner('b@test.com');
        $principal = McpPrincipal::for($owner, null, ['mcp:read']);

        $this->expectException(InvalidArgumentException::class);
        (new AccountsSegmentTool())->call(['segment' => 'all'], $principal);
    }

    public function test_segmento_sin_datos_personales(): void
    {
        $this->owner('c@test.com', published: false);
        $this->owner('d@test.com');
        $out = (new AccountsSegmentTool())->call(['segment' => 'no_published_menu'], McpPrincipal::for($this->admin(), null, ['mcp:read']));

        $this->assertSame(1 + 1, $out['total'], 'cliente sin carta publicada + el superadmin sin negocios');
        $json = json_encode($out);
        $this->assertStringNotContainsString('@test.com', $json);
        $this->assertArrayNotHasKey('email', $out['accounts'][0]);
    }

    public function test_cada_cliente_solo_ve_sus_cartas(): void
    {
        $mine = $this->owner('e@test.com');
        $this->owner('f@test.com');
        $out = (new MyMenusTool())->call([], McpPrincipal::for($mine, null, ['mcp:read']));

        $this->assertCount(1, $out['menus']);
        $this->assertSame((string) $mine->id, $out['menus'][0]['account_id']);

        $this->expectException(InvalidArgumentException::class);
        (new MyMenusTool())->call(['account' => (string) ($mine->id + 1)], McpPrincipal::for($mine, null, ['mcp:read']));
    }

    public function test_endpoint_mcp_con_clave_lista_las_herramientas(): void
    {
        $admin = $this->admin();
        $issued = app(ApiKeyCatalog::class)->create($admin, 'Claude', ['mcp:read'], 0);

        $res = $this->postJson('/api/v1/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['X-Api-Key' => $issued->secret()]);

        $res->assertOk();
        $names = collect($res->json('result.tools'))->pluck('name')->all();
        $this->assertContains('webnu_growth_summary', $names);
        $this->assertContains('webnu_accounts_segment', $names);
        $this->assertContains('webnu_menus_list', $names);
    }

    public function test_endpoint_mcp_sin_clave_rechaza(): void
    {
        $this->postJson('/api/v1/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
    }

    public function test_el_asistente_es_de_pro_y_plus(): void
    {
        $free = User::factory()->create(['email' => 'gratis@test.com', 'trial_ends_at' => null]);
        Company::create(['name' => 'Bar gratis', 'slug' => 'bar-gratis', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $free->id]);

        try {
            (new MyMenusTool())->call([], McpPrincipal::for($free, null, ['mcp:read']));
            $this->fail('Un plan gratuito no debería poder usar el asistente');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Pro y Plus', $e->getMessage());
        }

        try {
            (new \App\Mcp\ProposeSectionTool())->call(['company_id' => 1, 'name' => 'Postres'], McpPrincipal::for($free, null, ['mcp:propose']));
            $this->fail('Tampoco puede proponer cambios');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Pro y Plus', $e->getMessage());
        }

        // En prueba (cuenta como Pro) y el superadmin, sí.
        $pro = $this->owner('pro@test.com');
        $this->assertNotEmpty((new MyMenusTool())->call([], McpPrincipal::for($pro, null, ['mcp:read'])));
        $this->assertIsArray((new MyMenusTool())->call([], McpPrincipal::for($this->admin(), null, ['mcp:read'])));
    }

    public function test_franquicias_tambien_usa_el_asistente(): void
    {
        $franchise = User::factory()->create(['email' => 'cadena@test.com', 'trial_ends_at' => null, 'manual_plan_key' => 'franchise', 'manual_plan_until' => null]);
        Company::create(['name' => 'Cadena', 'slug' => 'cadena', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $franchise->id]);

        $this->assertSame('franchise', app(\App\Services\UserPlanService::class)->planKey($franchise));
        $out = (new MyMenusTool())->call([], McpPrincipal::for($franchise, null, ['mcp:read']));
        $this->assertCount(1, $out['menus']);
    }
}
