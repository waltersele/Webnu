<?php

namespace Tests\Feature;

use App\Services\Marketing\MarketingConsent;
use App\User;
use Colorful\Saas\Events\UserRegistered;
use Colorful\Saas\Modules\Marketing\Models\MarketingCampaign;
use Colorful\Saas\Modules\Marketing\Models\MarketingTemplate;
use Colorful\Saas\Modules\Marketing\Models\MarketingTrigger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Módulo marketing del núcleo en Webnu: el registro propio de Webnu llega al núcleo,
 * el consentimiento es expreso y las secuencias llevan los textos de Webnu.
 */
class MarketingCoreTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $extra = []): User
    {
        $this->post('/register', array_merge([
            'name' => 'Marta', 'email' => 'marta@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'business_name' => 'Bar Marta', 'privacy_policy' => '1',
        ], $extra))->assertRedirect(route('admin.onboarding'));

        return User::where('email', 'marta@example.com')->firstOrFail();
    }

    public function test_el_registro_de_webnu_emite_el_evento_del_nucleo(): void
    {
        Event::fake([UserRegistered::class]);

        event(new Registered(User::factory()->create()));

        Event::assertDispatched(UserRegistered::class);
    }

    public function test_formulario_de_registro_ofrece_el_consentimiento_sin_marcar(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input type="checkbox" name="marketing_opt_in" value="1"\s*class=/', $html);
    }

    public function test_sin_consentimiento_no_recibe_marketing(): void
    {
        $user = $this->register();

        $this->assertFalse(MarketingConsent::allows($user));
    }

    public function test_con_consentimiento_se_guarda_y_entra_en_la_secuencia(): void
    {
        $user = $this->register(['marketing_opt_in' => '1']);

        $this->assertTrue(MarketingConsent::allows($user));
        $this->assertGreaterThan(0, DB::table('saas_marketing_enrollments')->where('billable_id', $user->id)->count());
    }

    public function test_ajustes_permite_activar_y_retirar_el_consentimiento(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);

        $this->get(route('admin.settings'))->assertOk()->assertSee('Comunicaciones');

        $this->put(route('admin.settings.marketing'), ['marketing' => '1'])->assertRedirect();
        $this->assertTrue(MarketingConsent::allows($user));

        $this->put(route('admin.settings.marketing'), ['marketing' => '0'])->assertRedirect();
        $this->assertFalse(MarketingConsent::allows($user));
    }

    public function test_onboarding_sin_bienvenida_duplicada_y_textos_de_webnu(): void
    {
        $this->artisan('saas:marketing:sequences')->assertSuccessful();

        $onboarding = MarketingCampaign::query()->where('key', 'onboarding')->firstOrFail();
        $this->assertSame(['stuck'], MarketingTrigger::query()->where('campaign_id', $onboarding->id)->pluck('key')->all());

        $this->assertSame('Tu carta está a medio hacer', MarketingTemplate::query()->where('key', 'onboarding.stuck')->where('locale', 'es')->value('subject'));
        $this->assertSame('Tu código QR te está esperando', MarketingTemplate::query()->where('key', 'activation.nudge')->where('locale', 'es')->value('subject'));
        $this->assertTrue(MarketingCampaign::query()->where('key', 'activation')->exists(), 'El núcleo instala el resto de campañas');
    }

    public function test_quien_consiente_y_no_termina_recibe_el_recordatorio_al_dia_siguiente(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $user = $this->register(['marketing_opt_in' => '1']);

        Carbon::setTestNow('2026-12-02 11:00:00');
        $this->artisan('saas:marketing:sequences')->assertSuccessful();
        $this->artisan('saas:marketing:dispatch')->assertSuccessful();

        $send = DB::table('saas_marketing_sends')->where('billable_id', $user->id)->first();
        $this->assertNotNull($send, 'Debe encolarse el recordatorio «carta sin terminar»');
        $this->assertSame('sent', $send->status);
        $this->assertSame('onboarding.stuck', DB::table('saas_marketing_templates')->where('id', $send->template_id)->value('key'));
        Carbon::setTestNow();
    }

    public function test_quien_publica_su_carta_no_recibe_el_recordatorio(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $user = $this->register(['marketing_opt_in' => '1']);
        $this->actingAs($user)->post(route('admin.onboarding.skip'));

        Carbon::setTestNow('2026-12-02 11:00:00');
        $this->artisan('saas:marketing:sequences')->assertSuccessful();
        $this->artisan('saas:marketing:dispatch')->assertSuccessful();

        $this->assertGreaterThan(0, DB::table('saas_marketing_enrollments')->where('billable_id', $user->id)->count());
        $this->assertSame(0, DB::table('saas_marketing_sends')->where('billable_id', $user->id)->where('status', 'sent')->count());
        Carbon::setTestNow();
    }
}
