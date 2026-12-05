<?php

namespace Tests\Feature;

use App\Company;
use App\Mcp\ProposeProductUpdateTool;
use App\Mcp\ReviewProposalsTool;
use App\McpProposal;
use App\Product;
use App\Section;
use App\User;
use Colorful\Saas\Modules\Mcp\McpPrincipal;
use Colorful\Saas\Modules\Mcp\McpToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aceptar propuestas sin dar vueltas: desde el chat, «Aceptar todas» y siempre a mano en el menú. */
class McpProposalsReviewTest extends TestCase
{
    use \Tests\Concerns\PassesTwoFactor;
    use RefreshDatabase;

    private User $owner;

    private Company $company;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['email' => 'dueno@test.com', 'trial_ends_at' => now()->addDays(10), 'onboarding_completed_at' => now(), 'ai_apply_from_chat' => true]);
        $this->company = Company::create(['name' => 'Bar Pepe', 'slug' => 'bar-pepe', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $this->owner->id]);
        $section = Section::create(['name' => 'Entrantes', 'order' => 1, 'enabled' => true, 'company_id' => $this->company->id]);
        $this->product = Product::create(['name' => 'Croquetas', 'description' => null, 'price_unit' => '8,00', 'price_portion' => null, 'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $section->id]);
    }

    private function principal(?User $user = null): McpPrincipal
    {
        return McpPrincipal::for($user ?? $this->owner, null, ['mcp:read', 'mcp:propose']);
    }

    private function propose(string $price): int
    {
        return (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => $price],
        ], $this->principal())['proposal_id'];
    }

    public function test_el_borrador_le_dice_a_la_ia_como_aplicarlo_en_el_chat(): void
    {
        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '9'],
        ], $this->principal());

        $this->assertStringContainsString('webnu_proposals_review', $out['note']);
    }

    public function test_aplicar_desde_el_chat_cambia_la_carta_y_registra_quien(): void
    {
        $id = $this->propose('9,50');

        $out = (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'apply'], $this->principal());

        $this->assertSame(McpProposal::APPLIED, $out['results'][0]['status']);
        $this->assertSame('9,50', $this->product->fresh()->price_unit);
        $this->assertSame($this->owner->id, McpProposal::find($id)->reviewed_by);
        $this->assertStringContainsString('bar-pepe', (string) $out['menu_url']);
    }

    public function test_descartar_desde_el_chat_no_toca_la_carta(): void
    {
        $id = $this->propose('12');

        (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'discard'], $this->principal());

        $this->assertSame('8,00', $this->product->fresh()->price_unit);
        $this->assertSame(McpProposal::REJECTED, McpProposal::find($id)->status);
    }

    public function test_no_aplica_propuestas_de_otra_cuenta_ni_dos_veces(): void
    {
        $id = $this->propose('9');
        $other = User::factory()->create(['email' => 'otro@test.com', 'trial_ends_at' => now()->addDays(10), 'onboarding_completed_at' => now(), 'ai_apply_from_chat' => true]);
        Company::create(['name' => 'Otro', 'slug' => 'otro', 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $other->id]);

        $out = (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'apply'], $this->principal($other));
        $this->assertSame('not_found', $out['results'][0]['status']);
        $this->assertSame('8,00', $this->product->fresh()->price_unit);

        (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'apply'], $this->principal());
        $again = (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'discard'], $this->principal());
        $this->assertSame(McpProposal::APPLIED, $again['results'][0]['status']);
        $this->assertSame('9,00', $this->product->fresh()->price_unit);
    }

    public function test_la_herramienta_se_ofrece_como_escritura(): void
    {
        $tool = new ReviewProposalsTool();
        $this->assertFalse($tool->readOnly());
        $this->assertSame('mcp:propose', $tool->scope());
        $this->assertContains(ReviewProposalsTool::class, config('saas.mcp.tools'));
    }

    public function test_aceptar_todas_en_el_panel(): void
    {
        $this->propose('9');
        (new \App\Mcp\ProposeSectionTool())->call(['company_id' => $this->company->id, 'action' => 'create', 'name' => 'Postres'], $this->principal());

        $html = $this->actingAs($this->owner)->get(route('admin.proposals.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Aceptar todas', $html);

        $this->actingAs($this->owner)->post(route('admin.proposals.approve-all'))->assertRedirect()->assertSessionHas('success', '2 cambios aplicados en tu carta.');
        $this->assertSame(0, McpProposal::pending()->count());
        $this->assertSame('9,00', $this->product->fresh()->price_unit);
        $this->assertTrue(Section::where('company_id', $this->company->id)->where('name', 'Postres')->exists());
    }

    public function test_propuestas_siempre_en_el_menu_principal(): void
    {
        $html = $this->actingAs($this->owner)->get(route('admin.ai-assistant'))->assertOk()->getContent();
        $this->assertStringContainsString('href="' . route('admin.proposals.index') . '"', $html);
        $this->assertStringContainsString('aria-label="Propuestas"', $html);

        $this->propose('9');
        $html = $this->actingAs($this->owner)->get(route('admin.ai-assistant'))->getContent();
        $this->assertStringContainsString('aria-label="1 pendientes"', $html);
    }

    public function test_por_defecto_solo_propuestas_y_la_ia_no_puede_aplicar(): void
    {
        $this->owner->forceFill(['ai_apply_from_chat' => false])->save();
        $this->assertFalse((bool) User::factory()->create()->fresh()->ai_apply_from_chat);

        $out = (new ProposeProductUpdateTool())->call([
            'company_id' => $this->company->id, 'product_id' => $this->product->id, 'changes' => ['price_unit' => '9'],
        ], $this->principal());
        $this->assertFalse($out['apply_from_chat']);
        $this->assertStringContainsString('solo propuestas', $out['note']);
        $this->assertStringNotContainsString('action=apply', $out['note']);

        try {
            (new ReviewProposalsTool())->call(['proposal_ids' => [$out['proposal_id']], 'action' => 'apply'], $this->principal());
            $this->fail('Debía rechazar aplicar desde el chat.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('/admin/propuestas', $e->getMessage());
        }
        $this->assertSame('8,00', $this->product->fresh()->price_unit);
        $this->assertSame(McpProposal::PENDING, McpProposal::find($out['proposal_id'])->status);

        // Descartar sí se puede: no cambia la carta.
        (new ReviewProposalsTool())->call(['proposal_ids' => [$out['proposal_id']], 'action' => 'discard'], $this->principal());
        $this->assertSame(McpProposal::REJECTED, McpProposal::find($out['proposal_id'])->status);
    }

    public function test_el_cliente_elige_el_modo_y_ve_la_advertencia(): void
    {
        $this->owner->forceFill(['ai_apply_from_chat' => false])->save();

        $html = $this->actingAs($this->owner)->get(route('admin.ai-assistant'))->assertOk()->getContent();
        $this->assertStringContainsString('Solo propuestas', $html);
        $this->assertStringContainsString('Aplicar desde el chat', $html);
        $this->assertMatchesRegularExpression('/data-wn-ai-mode-warning\s+hidden/', $html);

        $this->actingAs($this->owner)->put(route('admin.ai-assistant.mode'), ['mode' => 'chat'])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue($this->owner->fresh()->ai_apply_from_chat);
        $html = $this->actingAs($this->owner)->get(route('admin.ai-assistant'))->getContent();
        $this->assertStringContainsString('tu carta publicada cambia en cuanto le dices', $html);
        $this->assertDoesNotMatchRegularExpression('/data-wn-ai-mode-warning\s+hidden/', $html);

        $this->actingAs($this->owner)->put(route('admin.ai-assistant.mode'), ['mode' => 'proposals'])->assertRedirect();
        $this->assertFalse($this->owner->fresh()->ai_apply_from_chat);

        $this->actingAs($this->owner)->put(route('admin.ai-assistant.mode'), ['mode' => 'otro'])->assertSessionHasErrors('mode');
    }

    public function test_entrando_como_admin_no_se_cambia_el_modo(): void
    {
        $this->owner->forceFill(['ai_apply_from_chat' => false])->save();

        $this->actingAs($this->owner)->withSession(['impersonator_id' => 1])
            ->put(route('admin.ai-assistant.mode'), ['mode' => 'chat'])->assertSessionHas('error');
        $this->assertFalse($this->owner->fresh()->ai_apply_from_chat);
    }

    private function superAdmin(): User
    {
        config(['platform.super_admin_emails' => ['jefe@test.com']]);

        return $this->passTwoFactor(User::factory()->create(['email' => 'jefe@test.com', 'trial_ends_at' => now()->addDays(10), 'onboarding_completed_at' => now(), 'ai_apply_from_chat' => true]));
    }

    public function test_un_superadmin_no_aplica_desde_el_chat_si_el_dueno_eligio_solo_propuestas(): void
    {
        $id = $this->propose('9');
        $this->owner->forceFill(['ai_apply_from_chat' => false])->save();
        $admin = $this->superAdmin();
        $this->assertTrue($this->principal($admin)->seesAllAccounts());

        $out = (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'apply'], $this->principal($admin));

        $this->assertSame(McpProposal::PENDING, $out['results'][0]['status']);
        $this->assertStringContainsString('solo propuestas', $out['results'][0]['message']);
        $this->assertSame('8,00', $this->product->fresh()->price_unit);
        $this->assertSame(McpProposal::PENDING, McpProposal::find($id)->status);

        // Con el ajuste del dueño activado, sí.
        $this->owner->forceFill(['ai_apply_from_chat' => true])->save();
        $out = (new ReviewProposalsTool())->call(['proposal_ids' => [$id], 'action' => 'apply'], $this->principal($admin));
        $this->assertSame(McpProposal::APPLIED, $out['results'][0]['status']);
    }

    public function test_aceptar_todas_de_un_superadmin_no_toca_cartas_de_clientes(): void
    {
        $this->propose('9');
        (new \App\Mcp\ProposeSectionTool())->call(['company_id' => $this->company->id, 'action' => 'create', 'name' => 'Postres'], $this->principal());
        $admin = $this->superAdmin();

        $html = $this->actingAs($admin)->get(route('admin.proposals.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Aceptar todas', $html);

        $this->actingAs($admin)->post(route('admin.proposals.approve-all'))->assertSessionHas('error', 'No hay propuestas pendientes.');
        $this->assertSame(2, McpProposal::pending()->count());
        $this->assertSame('8,00', $this->product->fresh()->price_unit);
    }

    public function test_aprobar_dos_veces_la_misma_propuesta_no_crea_duplicados(): void
    {
        $out = (new \App\Mcp\ProposeSectionTool())->call(['company_id' => $this->company->id, 'action' => 'create', 'name' => 'Postres'], $this->principal());
        $service = app(\App\Services\Mcp\ProposalService::class);

        // Dos peticiones que cargaron la propuesta cuando aún estaba pendiente (doble clic, panel y chat a la vez).
        $first = McpProposal::find($out['proposal_id']);
        $second = McpProposal::find($out['proposal_id']);

        $this->assertTrue($service->approve($first, $this->owner));
        $this->assertFalse($service->approve($second, $this->owner));

        $this->assertSame(1, Section::where('company_id', $this->company->id)->where('name', 'Postres')->count());
        $this->assertSame(McpProposal::APPLIED, McpProposal::find($out['proposal_id'])->status);
    }
}
