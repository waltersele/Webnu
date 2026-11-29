<?php

namespace Tests\Feature;

use App\BlogCategory;
use App\BlogPost;
use App\Filament\Pages\Analytics;
use App\Filament\Pages\Billing;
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
use Tests\TestCase;

class PanelWebnuPagesTest extends TestCase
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
        $this->actingAs($this->admin);
    }

    public function test_paginas_de_webnu_cargan(): void
    {
        Livewire::test(Analytics::class)->assertOk()->call('setDays', 7)->assertSet('days', 7);
        Livewire::test(Billing::class)->assertOk()->assertSee('Catálogo');
        Livewire::test(Sales::class)->assertOk()->assertSee('Comerciales');
        Livewire::test(Settings::class)->assertOk()->assertSee('Emails de contacto');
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

        foreach ([Analytics::class, Billing::class, Sales::class, Settings::class] as $page) {
            $this->assertFalse($page::canAccess(), $page);
        }
    }

    public function test_configuracion_guarda_contacto_y_conserva_secretos(): void
    {
        PlatformSetting::setValue('stripe_secret', 'sk_test_guardado');

        Livewire::test(Settings::class)
            ->set('data.contact_leads_email', 'leads@webnu.es')
            ->set('data.contact_suggestions_email', 'sug@webnu.es')
            ->set('data.contact_public_email', 'hello@webnu.es')
            ->set('data.stripe_secret', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('leads@webnu.es', PlatformSetting::getValue('contact_leads_email'));
        $this->assertSame('hello@webnu.es', PlatformSetting::getValue('contact_public_email'));
        $this->assertSame('sk_test_guardado', PlatformSetting::stripeSecret(), 'Un secreto vacío no debe borrarse');
    }

    public function test_configuracion_de_resend_desde_el_panel(): void
    {
        $this->assertSame('Webnu <hello@webnu.es>', config('saas.marketing.resend.from'), 'Remitente por defecto: hello@');

        Livewire::test(Settings::class)
            ->assertSee('Marketing (Resend)')
            ->set('data.resend_api_key', 're_test_123456')
            ->set('data.resend_webhook_secret', 'whsec_test_123456')
            ->set('data.marketing_sending_enabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('re_test_123456', PlatformSetting::resendApiKey());
        $this->assertNotSame('re_test_123456', PlatformSetting::query()->find('resend_api_key')->value, 'La clave se guarda cifrada');
        $this->assertSame('re_test_123456', config('saas.marketing.resend.key'));
        $this->assertSame('whsec_test_123456', config('saas.marketing.resend.webhook_secret'));
        $this->assertSame('resend', config('saas.marketing.transport'));

        // Guardar con los secretos vacíos no los borra; apagar el envío vuelve a solo registrar.
        config(['saas.marketing.transport' => 'log']);
        Livewire::test(Settings::class)
            ->set('data.resend_api_key', '')
            ->set('data.marketing_sending_enabled', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('re_test_123456', PlatformSetting::resendApiKey());
        $this->assertSame('log', config('saas.marketing.transport'));
    }

    public function test_configuracion_de_resend_rechaza_claves_que_no_son_de_resend(): void
    {
        Livewire::test(Settings::class)
            ->set('data.resend_api_key', 'sk_live_no')
            ->set('data.marketing_from', 'no es un remitente')
            ->call('save')
            ->assertHasErrors();
    }

    public function test_configuracion_valida_emails(): void
    {
        Livewire::test(Settings::class)
            ->set('data.contact_leads_email', 'no-es-email')
            ->call('save')
            ->assertHasErrors();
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
        $this->get('/admin/platform/billing')->assertRedirect('/panel/precios-stripe');
        $this->get('/admin/platform/blog')->assertRedirect('/panel/blog');
    }
}
