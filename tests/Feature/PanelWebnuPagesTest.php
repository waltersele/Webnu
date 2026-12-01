<?php

namespace Tests\Feature;

use App\BlogCategory;
use App\BlogPost;
use App\Filament\Pages\Analytics;
use App\Filament\Pages\Sales;
use App\Filament\Pages\Settings;
use App\Filament\Resources\BlogCategoryResource\Pages\ManageBlogCategories;
use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\ListBlogPosts;
use App\PlatformSetting;
use App\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Concerns\PassesTwoFactor;
use Tests\TestCase;

class PanelWebnuPagesTest extends TestCase
{
    use PassesTwoFactor;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $this->admin = $this->passTwoFactor(User::create([
            'name' => 'Super', 'email' => 'super@test.com', 'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
        ]));
        Filament::setCurrentPanel(Filament::getPanel('saas'));
        $this->actingAs($this->admin);
    }

    public function test_paginas_de_webnu_cargan(): void
    {
        Livewire::test(Analytics::class)->assertOk()->call('setDays', 7)->assertSet('days', 7);
        Livewire::test(\Colorful\Saas\Filament\Resources\Plans\Pages\ListPlans::class)->assertOk()->call('loadTable')->assertSee('Pro')->assertSee('Plus');
        Livewire::test(Sales::class)->assertOk()->assertSee('Comerciales');
        Livewire::test(Settings::class)->assertOk()->assertSee('Logotipo');
        Livewire::test(ListBlogPosts::class)->assertOk();
        Livewire::test(ManageBlogCategories::class)->assertOk();
    }

    public function test_embudo_del_nucleo_carga_con_eventos_de_webnu(): void
    {
        \App\Services\Analytics\FunnelEvents::record('signed_up', $this->admin);

        Livewire::test(\Colorful\Saas\Filament\Pages\Embudo::class)->assertOk();
        Livewire::test(\Colorful\Saas\Filament\Resources\AdSpends\Pages\ListAdSpend::class)->assertOk();
    }

    public function test_marketing_del_nucleo_carga_en_el_panel(): void
    {
        $this->artisan('saas:marketing:sequences');

        Livewire::test(\Colorful\Saas\Filament\Pages\MarketingOverview::class)->assertOk();
        Livewire::test(\Colorful\Saas\Filament\Resources\MarketingCampaigns\Pages\ListMarketingCampaigns::class)->assertOk()->call('loadTable')->assertSee('Onboarding');
        Livewire::test(\Colorful\Saas\Filament\Resources\MarketingTemplates\Pages\ListMarketingTemplates::class)->assertOk()->call('loadTable')->searchTable('onboarding.stuck')->assertSee('Tu carta está a medio hacer');
        Livewire::test(\Colorful\Saas\Filament\Resources\MarketingSegments\Pages\ListMarketingSegments::class)->assertOk();
        Livewire::test(\Colorful\Saas\Filament\Resources\MarketingSends\Pages\ListMarketingSends::class)->assertOk();
    }

    public function test_cliente_no_ve_las_paginas(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([Analytics::class, Sales::class, Settings::class] as $page) {
            $this->assertFalse($page::canAccess(), $page);
        }
    }

    private function ajustesCon2fa()
    {
        $this->admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        request()->setLaravelSession(app('session.store'));
        \Colorful\Saas\Modules\Admin\Support\TwoFactorSession::markPassed(request(), $this->admin);

        return Livewire::test(\Colorful\Saas\Filament\Pages\Ajustes::class)->assertOk();
    }

    public function test_ajustes_del_nucleo_muestran_las_claves_de_webnu(): void
    {
        Livewire::test(\Colorful\Saas\Filament\Pages\Ajustes::class)->assertOk()
            ->assertSee('Correo: servidor SMTP')
            ->assertSee('Contacto: leads')
            ->assertSee('Stripe: clave secreta (sk_…)')
            ->assertSee('TVPik: app key')
            ->assertSee('Cartelería: app key')
            ->assertSee('Pre-alta: clave de ingesta')
            ->assertSee('Content connector: secreto')
            ->assertSee('Plausible: URL upstream (proxy)')
            ->assertSee('Medición: GA4 (G-XXXX)');
    }

    public function test_ajustes_guarda_contacto_y_conserva_secretos(): void
    {
        PlatformSetting::setValue('stripe_secret', 'sk_test_guardado');

        $this->ajustesCon2fa()
            ->set('values.contact__leads_email', 'leads@webnu.es')
            ->set('values.contact__public_email', 'hello@webnu.es')
            ->call('save', 'contact')
            ->set('values.stripe__secret', '')
            ->call('save', 'webnu_stripe')
            ->assertHasNoErrors();

        // Webnu lee lo que se guarda en Ajustes del núcleo.
        $this->assertSame('leads@webnu.es', PlatformSetting::getValue('contact_leads_email'));
        $this->assertSame('hello@webnu.es', PlatformSetting::contactPublicEmail());
        $this->assertSame('sk_test_guardado', PlatformSetting::stripeSecret(), 'Un secreto vacío no debe borrarse');
    }

    public function test_ajustes_guarda_claves_propias_de_webnu_cifradas(): void
    {
        $this->ajustesCon2fa()
            ->set('values.tvpik__app_key', 'tvpik-clave-secreta-123')
            ->set('values.tvpik__stub_screens', true)
            ->call('save', 'tvpik')
            ->assertHasNoErrors();

        $this->assertSame('tvpik-clave-secreta-123', PlatformSetting::tvpikAppKey());
        $this->assertTrue(PlatformSetting::tvpikStubScreens());
        $raw = \Illuminate\Support\Facades\DB::table('saas_platform_settings')->where('key', 'tvpik.app_key')->value('value_encrypted');
        $this->assertStringNotContainsString('tvpik-clave-secreta-123', (string) $raw);
    }

    public function test_resend_se_configura_en_ajustes_del_nucleo(): void
    {
        $this->ajustesCon2fa()
            ->assertSee('Resend')
            ->set('values.resend__secret', 're_test_123456')
            ->call('save', 'marketing')
            ->assertHasNoErrors();

        $this->assertSame('re_test_123456', app(\Colorful\Saas\Contracts\PlatformSettings::class)->get('resend.secret'));
        $this->assertSame('Webnu <hello@webnu.es>', config('saas.marketing.resend.from'));
    }

    public function test_ajustes_sin_2fa_no_guarda(): void
    {
        $this->admin->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();

        Livewire::test(\Colorful\Saas\Filament\Pages\Ajustes::class)
            ->set('values.contact__leads_email', 'otro@webnu.es')
            ->call('save', 'contact')
            ->assertForbidden();
    }

    public function test_configuracion_antigua_redirige_a_ajustes(): void
    {
        $this->get('/panel/configuracion')->assertRedirect('/panel/ajustes');
    }

    public function test_blog_crear_y_editar_articulo(): void
    {
        $category = BlogCategory::create(['name' => 'Guías', 'slug' => 'guias']);

        Livewire::test(CreateBlogPost::class)
            ->fillForm([
                'status' => BlogPost::STATUS_DRAFT,
                'blog_category_id' => $category->id,
                'translations' => ['es' => ['title' => 'Carta QR para bares', 'body' => 'Contenido']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = BlogPost::with('translations')->firstOrFail();
        $this->assertSame('Carta QR para bares', $post->translationFor('es')->title);
        $this->assertSame($category->id, $post->blog_category_id);

        Livewire::test(EditBlogPost::class, ['record' => $post->getKey()])
            ->assertFormSet(['translations.es.title' => 'Carta QR para bares'])
            ->fillForm(['translations' => ['es' => ['title' => 'Carta QR para bares y cafeterías', 'body' => 'Contenido']]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Carta QR para bares y cafeterías', $post->fresh()->translationFor('es')->title);
    }

    public function test_blog_sin_contenido_no_se_guarda(): void
    {
        Livewire::test(CreateBlogPost::class)
            ->fillForm(['status' => BlogPost::STATUS_DRAFT, 'translations' => ['es' => ['title' => '', 'body' => '']]])
            ->call('create');

        $this->assertSame(0, BlogPost::count());
    }

    public function test_paginas_antiguas_redirigen_al_panel(): void
    {
        $this->get('/admin/platform')->assertRedirect('/panel');
        $this->get('/admin/platform/users')->assertRedirect('/panel/users');
        $this->get('/admin/platform/users/' . $this->admin->id)->assertRedirect('/panel/users/' . $this->admin->id . '/edit');
        $this->get('/admin/platform/comercial')->assertRedirect('/panel/comercial');
        $this->get('/admin/platform/billing')->assertRedirect('/panel/plans');
        $this->get('/panel/precios-stripe')->assertRedirect('/panel/plans');
        $this->get('/admin/platform/blog')->assertRedirect('/panel/blog');
    }
}
