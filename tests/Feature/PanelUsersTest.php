<?php

namespace Tests\Feature;

use App\Company;
use App\Filament\Pages\Dashboard;
use App\Filament\RelationManagers\UserCompaniesRelationManager;
use Colorful\Saas\Filament\Resources\UserResource;
use Colorful\Saas\Filament\Resources\Users\Pages\EditUser as ViewClient;
use Colorful\Saas\Filament\Resources\Users\Pages\ListUsers as ListClients;
use App\Filament\Widgets\PlatformStatsWidget;
use App\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PanelUsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $this->admin = User::create([
            'name' => 'Super', 'email' => 'super@test.com', 'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
        ]);
        Filament::setCurrentPanel(Filament::getPanel('saas'));
    }

    private function client(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['email' => 'bar@test.com', 'plan' => 'free'], $attrs));
        Company::create([
            'name' => 'Bar Test', 'slug' => 'bar-test-' . $user->id, 'template' => 'pasion',
            'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id,
        ]);

        return $user;
    }

    public function test_dashboard_y_metricas_para_superadmin(): void
    {
        $this->client();
        $this->actingAs($this->admin);

        Livewire::test(Dashboard::class)->assertOk();
        Livewire::test(PlatformStatsWidget::class)->assertSee('Clientes totales')->assertSee('MRR estimado');
    }

    public function test_una_sola_seccion_de_usuarios_con_lo_de_webnu(): void
    {
        $client = $this->client();
        $this->actingAs($this->admin);

        $this->assertFalse(class_exists('App\\Filament\\Resources\\ClientResource'), 'No debe haber una sección de clientes aparte');

        Livewire::test(ListClients::class)
            ->assertTableColumnExists('webnu_plan')
            ->assertTableColumnExists('companies_count')
            ->assertTableColumnExists('suspended_at')
            ->assertTableColumnDoesNotExist('saas_suspended_at')
            ->assertTableColumnDoesNotExist('saas_deletion_scheduled_at')
            ->assertTableActionDoesNotExist('suspend')
            ->assertTableActionDoesNotExist('scheduleDeletion')
            ->assertActionExists('exportCsv')
            ->assertCanSeeTableRecords([$client])
            ->searchTable('bar@test.com')
            ->assertCanSeeTableRecords([$client]);
    }

    public function test_cliente_normal_no_accede(): void
    {
        $this->actingAs($this->client());

        $this->assertFalse(UserResource::canAccess());
    }

    public function test_ficha_cambia_el_plan(): void
    {
        $client = $this->client();
        $this->actingAs($this->admin);

        Livewire::test(ViewClient::class, ['record' => $client->getKey()])
            ->assertSee('Webnu · plan y facturación')
            ->callAction('webnuEditPlan', ['plan' => 'pro', 'tvpik_extra_screens' => 2, 'manual_plan_key' => null])
            ->assertHasNoActionErrors();

        $this->assertSame('pro', $client->fresh()->plan);
        $this->assertSame(2, (int) $client->fresh()->tvpik_extra_screens);
    }

    public function test_suspender_y_reactivar_con_el_servicio_de_webnu(): void
    {
        $client = $this->client();
        $this->actingAs($this->admin);

        Livewire::test(ViewClient::class, ['record' => $client->getKey()])->callAction('webnuSuspend');
        $this->assertTrue($client->fresh()->isSuspended());
        $this->assertSame('admin', $client->fresh()->suspended_reason);

        Livewire::test(ViewClient::class, ['record' => $client->getKey()])->callAction('webnuUnsuspend');
        $this->assertFalse($client->fresh()->isSuspended());
    }

    public function test_borrado_exige_email_y_no_borra_si_no_coincide(): void
    {
        $client = $this->client();
        $this->actingAs($this->admin);

        Livewire::test(ViewClient::class, ['record' => $client->getKey()])
            ->callAction('webnuSafeDelete', ['confirm_email' => 'otro@test.com'])
            ->assertHasActionErrors(['confirm_email']);

        $this->assertDatabaseHas('users', ['id' => $client->id]);
    }

    public function test_borrado_con_email_correcto_guarda_copia_y_borra(): void
    {
        $client = $this->client();
        $id = $client->id;
        $this->actingAs($this->admin);

        Livewire::test(ViewClient::class, ['record' => $id])
            ->callAction('webnuSafeDelete', ['confirm_email' => 'bar@test.com'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('users', ['id' => $id]);
        $this->assertCount(1, File::glob(config('platform.deleted_users_path') . "/user-{$id}-*.json"));
    }

    public function test_publicar_y_despublicar_negocio(): void
    {
        $client = $this->client();
        $company = $client->companies()->first();
        $this->actingAs($this->admin);

        Livewire::test(UserCompaniesRelationManager::class, [
            'ownerRecord' => $client, 'pageClass' => ViewClient::class,
        ])->assertCanSeeTableRecords([$company])
            ->call('updateTableColumnState', 'enabled', (string) $company->getKey(), false);

        $this->assertFalse((bool) $company->fresh()->enabled);
    }

    public function test_filtros_de_suspendida_y_prueba(): void
    {
        $activa = $this->client();
        $suspendida = User::factory()->create(['email' => 'sus@test.com', 'suspended_at' => now(), 'trial_ends_at' => now()->addDays(5)]);
        $this->actingAs($this->admin);

        Livewire::test(ListClients::class)
            ->filterTable('webnu_suspended', true)
            ->assertCanSeeTableRecords([$suspendida])
            ->assertCanNotSeeTableRecords([$activa]);

        Livewire::test(ListClients::class)
            ->filterTable('webnu_trial', true)
            ->assertCanSeeTableRecords([$suspendida])
            ->assertCanNotSeeTableRecords([$activa]);
    }

    public function test_la_ficha_enlaza_a_la_carta_publica(): void
    {
        $client = $this->client();
        $company = $client->companies()->first();
        $this->actingAs($this->admin);

        Livewire::test(ViewClient::class, ['record' => $client->getKey()])
            ->assertActionVisible('webnuViewMenu')
            ->assertActionHasUrl('webnuViewMenu', $company->publicUrl())
            ->assertActionShouldOpenUrlInNewTab('webnuViewMenu')
            ->assertSee($company->publicUrl(), false)
            ->assertSee('Bar Test');

        $sinCarta = User::factory()->create(['email' => 'nada@test.com']);
        Livewire::test(ViewClient::class, ['record' => $sinCarta->getKey()])
            ->assertActionHidden('webnuViewMenu')
            ->assertSee('Sin cartas');
    }
}
