<?php

namespace Tests\Feature;

use Colorful\Saas\Modules\AiUsage\Models\AiUsage as AiUsageLog;
use App\MenuPreRegistration;
use App\Services\Ai\AiUsage;
use App\Services\MenuScan\GeminiMenuScanProvider;
use App\Services\MenuScan\MenuScanResult;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\PassesTwoFactor;
use Tests\TestCase;

class AiUsageTest extends TestCase
{
    use PassesTwoFactor;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['menu_scan.gemini.api_key' => 'AIzaTest123456']);
    }

    private function carta(): MenuScanResult
    {
        return MenuScanResult::fromSections([
            ['name' => 'Tapas', 'products' => [['name' => 'Ensaladilla Rusa', 'price_unit' => '3,00', 'allergens' => []]]],
        ], 'gemini');
    }

    public function test_records_tokens_and_cost_of_each_gemini_call(): void
    {
        $usage = app(AiUsage::class);
        $usage->as('carta_express_photo', fn () => $usage->record([
            'modelVersion' => 'gemini-2.5-flash-lite',
            'usageMetadata' => ['promptTokenCount' => 2000, 'candidatesTokenCount' => 3000, 'thoughtsTokenCount' => 1000],
        ], 'x'));

        $log = AiUsageLog::firstOrFail();
        $this->assertSame('carta_express_photo', $log->function);
        $this->assertSame('gemini', $log->provider);
        $this->assertSame('gemini-2.5-flash-lite', $log->model);
        $this->assertSame(2000, $log->input_tokens);
        $this->assertSame(4000, $log->output_tokens);
        // 2.000 × 0,10 $/M + 4.000 × 0,40 $/M = 0,0018 $
        $this->assertEqualsWithDelta(0.0018, (float) $log->cost_usd, 0.000001);
    }

    public function test_grounded_searches_cost_only_beyond_the_free_daily_allowance(): void
    {
        config(['ai_costs.grounded_free_per_day' => 1]);
        $usage = app(AiUsage::class);
        $usage->record(['usageMetadata' => []], 'm', true);
        $usage->record(['usageMetadata' => []], 'm', true);

        $this->assertEquals([0.0, 0.035], AiUsageLog::orderBy('id')->pluck('cost_usd')->map(fn ($c) => (float) $c)->all());
    }

    public function test_daily_budget_stops_the_public_tool(): void
    {
        config(['ai_costs.public_daily_budget_usd' => 1.0]);
        AiUsageLog::create(['function' => 'carta_express_photo', 'cost_usd' => 1.2]);
        $this->mock(GeminiMenuScanProvider::class, fn ($mock) => $mock->shouldNotReceive('scan'));

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'El Rinconcito de Noa', 'city' => 'Alicante'])
            ->assertStatus(503)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'límite diario'));

        $this->post('/tu-carta-gratis/foto', ['name' => 'Bar', 'files' => [UploadedFile::fake()->image('carta.jpg')]], ['Accept' => 'application/json'])
            ->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_photo_of_the_menu_creates_the_pre_alta(): void
    {
        $this->mock(GeminiMenuScanProvider::class, function ($mock) {
            $mock->shouldReceive('scan')->once()->withArgs(fn ($paths) => count($paths) === 2)->andReturn($this->carta());
        });

        $this->post('/tu-carta-gratis/foto', [
            'name' => 'El Rinconcito de Noa',
            'files' => [UploadedFile::fake()->image('pagina1.jpg'), UploadedFile::fake()->image('pagina2.jpg')],
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('source', 'upload_photo')
            ->assertJsonPath('name', 'El Rinconcito de Noa')
            ->assertJsonPath('products', 1);

        $registration = MenuPreRegistration::firstOrFail();
        $this->assertSame('upload_photo', $registration->source_meta['menu_source']);
        $this->assertSame('carta_express', $registration->source_meta['source']);
    }

    public function test_upload_rejects_mixed_pdf_and_photos_and_unreadable_photos(): void
    {
        $this->post('/tu-carta-gratis/foto', [
            'name' => 'Bar',
            'files' => [UploadedFile::fake()->create('carta.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('a.jpg')],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->mock(GeminiMenuScanProvider::class, fn ($mock) => $mock->shouldReceive('scan')->once()->andReturn(MenuScanResult::failed('nada', 'gemini')));
        $this->post('/tu-carta-gratis/foto', ['name' => 'Bar', 'files' => [UploadedFile::fake()->image('borrosa.jpg')]], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'más luz'));
        $this->assertSame(0, MenuPreRegistration::count());
    }

    public function test_superadmin_sees_the_ai_costs_page(): void
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $user = $this->passTwoFactor(User::factory()->create(['email' => 'super@test.com']));
        AiUsageLog::create(['function' => 'carta_express_photo', 'input_tokens' => 1500, 'output_tokens' => 3000, 'cost_usd' => 0.00135]);

        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('saas'));
        \Livewire\Livewire::actingAs($user)
            ->test(\App\Filament\Pages\AiCosts::class)
            ->assertOk()
            ->assertSee('Tu carta en 1 minuto · foto o PDF')
            ->assertSee('Coste por carta reclamada');
    }

    public function test_google_search_call_is_recorded_as_grounded(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '{"results":[]}']]]]],
            'usageMetadata' => ['promptTokenCount' => 300, 'candidatesTokenCount' => 200],
        ])]);

        $this->postJson('/tu-carta-gratis/buscar', ['name' => 'El Rinconcito de Noa', 'city' => 'Alicante'])->assertOk();

        $log = AiUsageLog::firstOrFail();
        $this->assertSame('carta_express_search', $log->function);
        $this->assertTrue($log->meta['grounded']);
        $this->assertSame(300, $log->input_tokens);
    }

    public function test_roi_counts_the_funnel_and_the_monthly_fee_of_those_accounts(): void
    {
        \App\PlatformAnalyticsDaily::create(['day' => now()->format('Y-m-d'), 'metric' => 'landing_pageview', 'dimension' => '/tu-carta-gratis', 'count' => 200]);
        $this->mock(GeminiMenuScanProvider::class, fn ($mock) => $mock->shouldReceive('scan')->andReturn($this->carta()));
        $this->post('/tu-carta-gratis/foto', ['name' => 'Bar Uno', 'files' => [UploadedFile::fake()->image('c.jpg')]], ['Accept' => 'application/json'])->assertOk();
        AiUsageLog::create(['function' => 'carta_express_photo', 'cost_usd' => 1.0]);

        $owner = User::factory()->create();
        MenuPreRegistration::first()->update(['claimed_user_id' => $owner->id, 'claimed_at' => now(), 'status' => MenuPreRegistration::STATUS_CLAIMED]);
        $planId = \DB::table('saas_plans')->insertGetId(['key' => 'roi-pro', 'name' => 'Pro', 'features' => '[]', 'limits' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        \DB::table('saas_plan_prices')->insert(['plan_id' => $planId, 'interval' => 'month', 'amount_cents' => 1500, 'currency' => 'eur', 'created_at' => now(), 'updated_at' => now()]);
        \DB::table('saas_subscriptions')->insert([
            'billable_type' => $owner->getMorphClass(), 'billable_id' => $owner->id, 'plan_key' => 'roi-pro', 'interval' => 'month',
            'status' => 'active', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $roi = app(\App\Services\Ai\AiUsageReport::class)->build(30)['roi'];

        $this->assertSame(200, $roi['visits']);
        $this->assertSame(1, $roi['menus']);
        $this->assertSame(1, $roi['claimed']);
        $this->assertSame(1, $roi['paying']);
        $this->assertEqualsWithDelta(15.0, $roi['mrr_eur'], 0.001);
        $this->assertEqualsWithDelta(0.9, $roi['cost_eur'], 0.001);
        $this->assertEqualsWithDelta((180 - 0.9) / 0.9 * 100, $roi['roi_year_pct'], 0.01);
    }

    public function test_logged_in_scans_are_recorded_against_the_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $usage = app(AiUsage::class);
        $usage->record(['usageMetadata' => ['promptTokenCount' => 10]], 'gemini-2.5-flash-lite');

        $this->assertSame((string) $user->id, AiUsageLog::firstOrFail()->account_id);
    }

    public function test_old_logs_are_copied_to_the_core_table_once(): void
    {
        \DB::table('ai_usage_logs')->insert(['feature' => 'carta_express_search', 'model' => 'm', 'input_tokens' => 5, 'output_tokens' => 7, 'grounded' => true, 'cost_usd' => 0.035, 'ok' => true, 'created_at' => now(), 'updated_at' => now()]);
        $migration = require base_path('database/migrations/2026_12_03_100000_copy_ai_usage_logs_to_saas_ai_usage.php');
        $migration->up();
        $migration->up();

        $this->assertSame(1, AiUsageLog::count());
        $row = AiUsageLog::firstOrFail();
        $this->assertSame('carta_express_search', $row->function);
        $this->assertTrue($row->meta['grounded']);
        $this->assertSame(1, \DB::table('ai_usage_logs')->count(), 'la tabla antigua no se toca');
        // La búsqueda copiada cuenta para el cupo gratuito de hoy.
        $this->assertEqualsWithDelta(0.035, app(AiUsage::class)->spentTodayUsd(), 0.000001);
    }

    public function test_core_ai_usage_page_shows_webnu_calls(): void
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $admin = $this->passTwoFactor(User::factory()->create(['email' => 'super@test.com', 'onboarding_completed_at' => now()]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('saas'));
        app(AiUsage::class)->as('carta_express_photo', fn () => app(AiUsage::class)->record(['modelVersion' => 'gemini-2.5-flash-lite', 'usageMetadata' => ['promptTokenCount' => 10]], null));

        \Livewire\Livewire::actingAs($admin)->test(\Colorful\Saas\Filament\Pages\ConsumoIa::class)
            ->assertOk()->assertSee('carta_express_photo');
    }
}
