<?php

namespace App\Services;

use App\Company;
use App\Menu;
use App\MenuItem;
use App\MenuSection;
use App\Product;
use App\Section;
use App\Services\MenuScan\MenuScanResult;
use App\Services\AllergenCatalogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuImportService
{
    public const MODE_APPEND = 'append';
    public const MODE_REPLACE = 'replace';

    /**
     * Importa la carta (secciones y productos) y, si vienen, los menús de precio cerrado
     * (Menú → secciones → platos). Los menús siempre se añaden: REPLACE solo sustituye la carta.
     *
     * @param array{sections?: array, menus?: array} $parsedMenu
     * @return int platos importados (de la carta y de los menús)
     */
    public function import(Company $company, array $parsedMenu, string $mode): int
    {
        $sections = MenuScanResult::normalizeSections($parsedMenu['sections'] ?? []);
        $menus = MenuScanResult::normalizeMenus($parsedMenu['menus'] ?? []);
        if (count($sections) === 0 && count($menus) === 0) {
            throw new \InvalidArgumentException('No hay secciones para importar.');
        }

        $productCount = 0;

        DB::transaction(function () use ($company, $sections, $menus, $mode, &$productCount) {
            $productCount += $this->importMenus($company, $menus);

            if ($sections === []) {
                return;
            }

            if ($mode === self::MODE_REPLACE) {
                $sectionIds = Section::where('company_id', $company->id)->pluck('id');
                Product::whereIn('section_id', $sectionIds)->delete();
                Section::where('company_id', $company->id)->delete();
                $sectionOrder = 0;
            } else {
                $sectionOrder = (int) Section::where('company_id', $company->id)->max('order');
            }

            foreach ($sections as $sectionData) {
                $sectionOrder++;
                $section = Section::create([
                    'name' => $sectionData['name'],
                    'order' => $sectionOrder,
                    'enabled' => true,
                    'company_id' => $company->id,
                ]);

                $productOrder = 0;
                foreach ($sectionData['products'] as $productData) {
                    $productOrder++;
                    $product = Product::create([
                        'name' => $productData['name'],
                        'description' => $productData['description'] ?? null,
                        'image' => null,
                        'video' => null,
                        'price_unit' => $productData['price_unit'] ?: '0,00',
                        'price_portion' => $productData['price_portion'] ?? null,
                        'order' => $productOrder,
                        'individual_sale' => false,
                        'weight_sale' => false,
                        'weight_unit_label' => null,
                        'highlight' => false,
                        'enabled' => true,
                        'section_id' => $section->id,
                    ]);

                    $allergenIds = AllergenCatalogService::matchIdsByNames($productData['allergens'] ?? []);
                    if (count($allergenIds) > 0) {
                        $product->allergens()->sync($allergenIds);
                    }

                    $productCount++;
                }
            }
        });

        return $productCount;
    }

    /** @param array<int, array<string, mixed>> $menus normalizados */
    protected function importMenus(Company $company, array $menus): int
    {
        if ($menus === []) {
            return 0;
        }

        // Respeta el límite de menús del plan (el de prueba incluido).
        $owner = $company->user;
        if ($owner) {
            $plans = app(UserPlanService::class);
            $max = $plans->maxMenus($owner);
            if ($max !== null) {
                $menus = array_slice($menus, 0, max(0, $max - $plans->menuCount($owner)));
            }
        }

        $count = 0;
        $position = (int) Menu::where('company_id', $company->id)->max('position');
        foreach ($menus as $menuData) {
            $menu = Menu::create([
                'company_id' => $company->id,
                'name' => $menuData['name'],
                'slug' => $this->uniqueMenuSlug($company->id, $menuData['name']),
                'price' => MenuScanResult::priceToDecimal($menuData['price']),
                'subtitle' => $menuData['subtitle'],
                'includes' => $menuData['includes'],
                'position' => ++$position,
                'enabled' => true,
            ]);
            foreach ($menuData['sections'] as $si => $sectionData) {
                $section = MenuSection::create([
                    'menu_id' => $menu->id,
                    'name' => $sectionData['name'],
                    'position' => $si,
                ]);
                foreach ($sectionData['items'] as $ii => $label) {
                    MenuItem::create([
                        'menu_id' => $menu->id,
                        'menu_section_id' => $section->id,
                        'product_id' => null,
                        'label' => $label,
                        'position' => $ii,
                    ]);
                    $count++;
                }
            }
        }

        return $count;
    }

    protected function uniqueMenuSlug(int $companyId, string $name): string
    {
        $base = substr(Str::slug($name) ?: 'menu-' . Str::lower(Str::random(6)), 0, 110);
        $candidate = $base;
        for ($i = 2; Menu::where('company_id', $companyId)->where('slug', $candidate)->exists(); $i++) {
            $candidate = $i > 200 ? $base . '-' . Str::lower(Str::random(4)) : $base . '-' . $i;
        }

        return $candidate;
    }
}
