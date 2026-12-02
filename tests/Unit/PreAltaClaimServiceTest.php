<?php

namespace Tests\Unit;

use App\Company;
use App\Menu;
use App\MenuItem;
use App\MenuSection;
use App\Product;
use App\MenuPreRegistration;
use App\Services\PreAlta\PreAltaClaimService;
use App\Services\PreAlta\PreAltaIdentityService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PreAltaClaimServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_creates_user_company_and_menu(): void
    {
        $identity = new PreAltaIdentityService();
        $token = $identity->generateClaimToken();

        $registration = MenuPreRegistration::create([
            'restaurant_name' => 'Restaurante Claim Test',
            'menu_json' => [
                'sections' => [
                    [
                        'name' => 'Principal',
                        'products' => [
                            [
                                'name' => 'Paella',
                                'description' => 'Arroz',
                                'price_unit' => '12,00',
                                'allergens' => [],
                            ],
                        ],
                    ],
                ],
            ],
            'public_slug' => $identity->generatePublicSlug(),
            'claim_token_hash' => $token['hash'],
            'status' => MenuPreRegistration::STATUS_PENDING,
            'media_manifest' => [],
            'expires_at' => now()->addDays(20),
        ]);

        $service = app(PreAltaClaimService::class);
        $result = $service->claim($token['plain'], [
            'name' => 'Dueño Test',
            'email' => 'claim-test@webnu.local',
            'password' => 'password123',
        ]);

        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertInstanceOf(Company::class, $result['company']);
        $this->assertTrue(Auth::check());

        $registration->refresh();
        $this->assertEquals(MenuPreRegistration::STATUS_CLAIMED, $registration->status);
        $this->assertSame([], $registration->menu_json);

        $this->assertEquals(1, $result['company']->sections()->count());
        $this->assertEquals(1, $result['company']->sections()->first()->products()->count());
    }

    public function test_claim_imports_set_price_menus_apart_from_the_carta(): void
    {
        $identity = new PreAltaIdentityService();
        $token = $identity->generateClaimToken();

        MenuPreRegistration::create([
            'restaurant_name' => 'Taberna Menús',
            'menu_json' => [
                'sections' => [
                    ['name' => 'Tapas', 'products' => [['name' => 'Croquetas', 'price_unit' => '7,90', 'allergens' => []]]],
                ],
                'menus' => [
                    [
                        'name' => 'Menú de grupo',
                        'price' => '50,00',
                        'subtitle' => 'Mínimo 10 personas',
                        'includes' => 'Bebida incluida',
                        'sections' => [
                            ['name' => 'Entrantes', 'items' => ['Ensaladilla', 'Berenjenas con miel']],
                            ['name' => 'Principal', 'items' => ['Rabo de toro']],
                        ],
                    ],
                ],
            ],
            'public_slug' => $identity->generatePublicSlug(),
            'claim_token_hash' => $token['hash'],
            'status' => MenuPreRegistration::STATUS_PENDING,
            'media_manifest' => [],
            'expires_at' => now()->addDays(20),
        ]);

        $result = app(PreAltaClaimService::class)->claim($token['plain'], [
            'name' => 'Dueña',
            'email' => 'menus-claim@webnu.local',
            'password' => 'password123',
        ]);
        $company = $result['company'];

        // La carta: un producto con su precio; el precio del menú no se reparte en los platos.
        $this->assertSame(1, Product::whereIn('section_id', $company->sections()->pluck('id'))->count());
        $this->assertSame('7,90', Product::first()->price_unit);

        $menu = Menu::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('Menú de grupo', $menu->name);
        $this->assertSame('menu-de-grupo', $menu->slug);
        $this->assertEquals(50.00, (float) $menu->price);
        $this->assertSame('Mínimo 10 personas', $menu->subtitle);
        $this->assertSame(['Entrantes', 'Principal'], MenuSection::where('menu_id', $menu->id)->orderBy('position')->pluck('name')->all());
        $this->assertSame(['Ensaladilla', 'Berenjenas con miel', 'Rabo de toro'], MenuItem::where('menu_id', $menu->id)->orderBy('menu_section_id')->orderBy('position')->pluck('label')->all());
    }
}
