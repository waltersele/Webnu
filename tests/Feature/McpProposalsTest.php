<?php

namespace Tests\Feature;

use App\Company;
use App\Mcp\MenuDetailTool;
use App\Mcp\ProposalsListTool;
use App\Mcp\ProposeMenuCreateTool;
use App\Mcp\ProposePriceChangesTool;
use App\Mcp\ProposeProductCreateTool;
use App\Mcp\ProposeProductUpdateTool;
use App\Mcp\ProposeSectionTool;
use App\McpProposal;
use App\Menu;
use App\Product;
use App\Section;
use App\User;
use Colorful\Saas\Modules\Mcp\McpPrincipal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class McpProposalsTest extends TestCase
{
    use \Tests\Concerns\PassesTwoFactor;
    use RefreshDatabase;

    private User $owner;

    private Company $company;

    private Section $section;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['email' => 'dueno@test.com', 'trial_ends_at' => now()->addDays(10), 'onboarding_completed_at' => now()]);
        $this->company = Company::create(['name' => 'Bar Pepe', 'slug' => 'bar-pepe', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $this->owner->id]);
        $this->section = Section::create(['name' => 'Entrantes', 'order' => 1, 'enabled' => true, 'company_id' => $this->company->id]);
        $this->product = Product::create(['name' => 'Croquetas', 'description' => null, 'price_unit' => '8,00', 'price_portion' => null, 'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $this->section->id]);
    }

    private function principal(?User $user = null, array $scopes = ['mcp:read', 'mcp:propose']): McpPrincipal
    {
        return McpPrincipal::for($user ?? $this->owner, null, $scopes);
    }

    public function test_detalle_de_carta_con_ids(): void
    {
        $out = (new MenuDetailTool())->call(['company_id' => $this->company->id], $this->principal());

        $this->assertSame($this->section->id, $out['sections'][0]['section_id']);
        $this->assertSame('Croquetas', $out['sections'][0]['products'][0]['name']);
        $this->assertSame('8,00', $out['sections'][0]['products'][0]['price_unit']);
    }

    public function test_proponer_no_cambia_la_carta_hasta_aceptar(): void
    {
        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id,
            'product_id' => $this->product->id,
            'changes' => ['price_unit' => '9.5', 'name' => 'Croquetas caseras'],
            'reason' => 'Subida de costes',
        ], $this->principal());

        $this->assertSame('pending', $out['status']);
        $this->assertSame('8,00', $this->product->fresh()->price_unit, 'la carta no cambia al proponer');
        $this->assertContains(['what' => 'Precio', 'before' => '8,00', 'after' => '9,50'], $out['changes']);

        $proposal = McpProposal::findOrFail($out['proposal_id']);
        $this->actingAs($this->owner)->post(route('admin.proposals.approve', $proposal))->assertRedirect();

        $this->assertSame('9,50', $this->product->fresh()->price_unit);
        $this->assertSame('Croquetas caseras', $this->product->fresh()->name);
        $this->assertSame(McpProposal::APPLIED, $proposal->fresh()->status);
        $this->assertSame($this->owner->id, $proposal->fresh()->reviewed_by);
    }

    public function test_no_se_aplica_si_la_carta_cambio_despues(): void
    {
        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '9,00'],
        ], $this->principal());
        $this->product->update(['price_unit' => '8,50']);

        $this->actingAs($this->owner)->post(route('admin.proposals.approve', $out['proposal_id']))->assertSessionHas('error');

        $this->assertSame('8,50', $this->product->fresh()->price_unit);
        $this->assertSame(McpProposal::FAILED, McpProposal::find($out['proposal_id'])->status);
    }

    public function test_descartar_no_toca_nada(): void
    {
        $out = (new ProposeSectionTool())->call(['company_id' => $this->company->id, 'action' => 'disable', 'section_id' => $this->section->id], $this->principal());

        $this->actingAs($this->owner)->post(route('admin.proposals.reject', $out['proposal_id']))->assertSessionHas('success');

        $this->assertTrue((bool) $this->section->fresh()->enabled);
        $this->assertSame(McpProposal::REJECTED, McpProposal::find($out['proposal_id'])->status);
    }

    public function test_no_puede_proponer_sobre_negocio_ajeno(): void
    {
        $other = User::factory()->create(['email' => 'otro@test.com']);

        $this->expectException(InvalidArgumentException::class);
        (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '1'],
        ], $this->principal($other));
    }

    public function test_no_puede_tocar_un_plato_de_otro_negocio(): void
    {
        $other = User::factory()->create(['email' => 'otro2@test.com']);
        $otherCompany = Company::create(['name' => 'Otro', 'slug' => 'otro', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $other->id]);

        $this->expectException(InvalidArgumentException::class);
        (new ProposeProductUpdateTool())->call([
            'company_id' => $otherCompany->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '1'],
        ], $this->principal($other));
    }

    public function test_otro_usuario_no_puede_aceptar(): void
    {
        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '20'],
        ], $this->principal());
        $other = User::factory()->create(['email' => 'intruso@test.com', 'trial_ends_at' => now()->addDays(10), 'onboarding_completed_at' => now()]);
        Company::create(['name' => 'Intruso', 'slug' => 'intruso', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $other->id]);

        $this->actingAs($other)->post(route('admin.proposals.approve', $out['proposal_id']))->assertNotFound();
        $this->assertSame('8,00', $this->product->fresh()->price_unit);
    }

    public function test_cambio_de_precios_en_bloque_y_plato_y_seccion_nuevos(): void
    {
        $prices = (new ProposePriceChangesTool())->call(['company_id' => $this->company->id, 'items' => [
            ['product_id' => $this->product->id, 'price_unit' => '8,40'],
        ]], $this->principal());
        $create = (new ProposeProductCreateTool())->call(['company_id' => $this->company->id, 'section_id' => $this->section->id, 'product' => [
            'name' => 'Patatas bravas', 'price_unit' => '6',
        ]], $this->principal());
        $section = (new ProposeSectionTool())->call(['company_id' => $this->company->id, 'action' => 'create', 'name' => 'Postres'], $this->principal());

        $this->assertSame(3, McpProposal::pending()->count());
        $this->assertFalse(Product::where('name', 'Patatas bravas')->exists());

        foreach ([$prices, $create, $section] as $p) {
            $this->actingAs($this->owner)->post(route('admin.proposals.approve', $p['proposal_id']));
        }

        $this->assertSame('8,40', $this->product->fresh()->price_unit);
        $this->assertSame('6,00', Product::where('name', 'Patatas bravas')->value('price_unit'));
        $this->assertTrue(Section::where('company_id', $this->company->id)->where('name', 'Postres')->exists());
        $this->assertSame(0, McpProposal::pending()->count());
    }

    public function test_menu_propuesto_se_crea_al_aceptar(): void
    {
        $out = (new ProposeMenuCreateTool())->call(['company_id' => $this->company->id, 'menu' => [
            'name' => 'Menú del día', 'price' => '14', 'includes' => 'Pan, bebida y postre',
            'sections' => [['name' => 'Primeros', 'items' => ['Ensalada', 'Lentejas']], ['name' => 'Segundos', 'items' => ['Merluza']]],
        ]], $this->principal());
        $this->assertSame(0, Menu::count());

        $this->actingAs($this->owner)->post(route('admin.proposals.approve', $out['proposal_id']));

        $this->assertSame(1, Menu::where('company_id', $this->company->id)->where('name', 'Menú del día')->count());
    }

    public function test_sin_permiso_de_proponer_no_ve_la_herramienta(): void
    {
        $tools = collect(app(\Colorful\Saas\Modules\Mcp\McpToolRegistry::class)->listTools($this->principal(null, ['mcp:read'])))->pluck('name');

        $this->assertContains('webnu_menu_detail', $tools);
        $this->assertNotContains('webnu_propose_product_update', $tools);
    }

    public function test_pagina_de_propuestas_y_lista_por_mcp(): void
    {
        (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '9'],
        ], $this->principal());

        $this->actingAs($this->owner)->get(route('admin.proposals.index'))
            ->assertOk()->assertSee('Cambiar «Croquetas»')->assertSee('Aceptar y aplicar');

        $list = (new ProposalsListTool())->call(['status' => 'pending'], $this->principal());
        $this->assertCount(1, $list['proposals']);
    }

    public function test_superadmin_ve_y_acepta_en_el_panel(): void
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $admin = $this->passTwoFactor(User::factory()->create(['email' => 'super@test.com', 'onboarding_completed_at' => now()]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('saas'));
        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['enabled' => false],
        ], $this->principal($admin));
        $this->assertStringEndsWith('/panel/propuestas', $out['review_url']);

        \Livewire\Livewire::actingAs($admin)->test(\App\Filament\Pages\Proposals::class)
            ->assertOk()->assertSee('Cambiar «Croquetas»')
            ->call('approve', $out['proposal_id']);

        $this->assertFalse((bool) $this->product->fresh()->enabled);
    }
}
