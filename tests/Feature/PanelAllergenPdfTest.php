<?php

namespace Tests\Feature;

use App\Allergen;
use App\Company;
use App\Product;
use App\Section;
use App\Services\AllergenCatalogService;
use App\Services\AllergenMenu\AllergenMenuService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAllergenPdfTest extends TestCase
{
    use RefreshDatabase;

    private function companyWithDishes(User $user, bool $withProducts = true): Company
    {
        app(AllergenCatalogService::class)->sync();

        $company = Company::create([
            'name' => 'Bar La Plaza',
            'slug' => 'bar-la-plaza-' . uniqid(),
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'user_id' => $user->id,
            'default_locale' => 'es',
        ]);

        if ($withProducts) {
            $section = Section::create(['name' => 'Tapas', 'order' => 1, 'enabled' => true, 'company_id' => $company->id]);
            $product = Product::create([
                'name' => 'Croquetas', 'description' => '', 'price_unit' => '7,90', 'price_portion' => null,
                'individual_sale' => true, 'order' => 1, 'enabled' => true, 'section_id' => $section->id,
            ]);
            $product->allergens()->sync([Allergen::where('name', 'Gluten')->value('id')]);
            Product::create([
                'name' => 'Oculto', 'description' => '', 'price_unit' => '1,00', 'price_portion' => null,
                'individual_sale' => true, 'order' => 2, 'enabled' => false, 'section_id' => $section->id,
            ]);
        }

        return $company;
    }

    public function test_free_user_downloads_allergen_table_with_webnu_brand(): void
    {
        $user = User::factory()->create(['slug' => 'owner-' . uniqid()]);
        $company = $this->companyWithDishes($user);

        $this->partialMock(AllergenMenuService::class, function ($mock) use ($company) {
            $mock->shouldReceive('table')->once()->withArgs(function ($name, $sections, $qrUrl, $brand) use ($company) {
                return $name === 'Bar La Plaza'
                    && $qrUrl === $company->publicUrl()
                    && $brand === true
                    && count($sections) === 1
                    && array_column($sections[0]['products'], 'name') === ['Croquetas']
                    && $sections[0]['products'][0]['allergens'] === ['Gluten'];
            })->andReturn('%PDF-fake');
        });

        $this->actingAs($user)->get(route('admin.menu-allergens', $company))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_real_pdf_is_generated(): void
    {
        $user = User::factory()->create(['slug' => 'owner-' . uniqid()]);
        $company = $this->companyWithDishes($user);

        $response = $this->actingAs($user)->get(route('admin.menu-allergens', $company))->assertOk();

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_other_users_cannot_download(): void
    {
        $owner = User::factory()->create(['slug' => 'owner-' . uniqid()]);
        $company = $this->companyWithDishes($owner);
        $other = User::factory()->create(['slug' => 'other-' . uniqid()]);

        $this->actingAs($other)->get(route('admin.menu-allergens', $company))->assertNotFound();
    }

    public function test_menu_without_dishes_redirects_with_error(): void
    {
        $user = User::factory()->create(['slug' => 'owner-' . uniqid()]);
        $company = $this->companyWithDishes($user, false);

        $this->actingAs($user)->from('/admin/sections')->get(route('admin.menu-allergens', $company))
            ->assertRedirect('/admin/sections')
            ->assertSessionHasErrors('allergens');
    }
}
