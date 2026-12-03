<?php

namespace App\Mcp;

use App\Menu;
use App\Section;
use Colorful\Saas\Contracts\McpTool;
use Colorful\Saas\Modules\Mcp\McpPrincipal;

/** La carta de un negocio con ids, para poder proponer cambios. Solo lectura. */
class MenuDetailTool implements McpTool
{
    use RequiresPaidPlan;

    use ResolvesCompany;

    public function name(): string
    {
        return 'webnu_menu_detail';
    }

    public function description(): string
    {
        return 'Webnu: carta completa de un negocio (secciones y platos con ids, precios, visibilidad y alérgenos) y sus menús de precio cerrado. Necesario antes de proponer cambios.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['company_id' => ['type' => 'integer', 'description' => 'Id del negocio (webnu_menus_list).']],
            'required' => ['company_id'],
            'additionalProperties' => false,
        ];
    }

    public function scope(): string
    {
        return 'mcp:read';
    }

    public function adminOnly(): bool
    {
        return false;
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        $sections = Section::where('company_id', $company->id)->orderBy('order')
            ->with(['products' => fn ($q) => $q->orderBy('order')->with('allergens:id,name')])
            ->limit(100)->get()
            ->map(fn (Section $s) => [
                'section_id' => $s->id,
                'name' => $s->name,
                'visible' => (bool) $s->enabled,
                'products' => $s->products->take(300)->map(fn ($p) => [
                    'product_id' => $p->id,
                    'name' => $p->name,
                    'description' => $p->description,
                    'price_unit' => $p->price_unit,
                    'price_portion' => $p->price_portion,
                    'visible' => (bool) $p->enabled,
                    'allergens' => $p->allergens->pluck('name')->values()->all(),
                ])->values()->all(),
            ])->all();

        $menus = Menu::where('company_id', $company->id)->with(['sections.items'])->limit(30)->get()
            ->map(fn (Menu $m) => [
                'menu_id' => $m->id,
                'name' => $m->name,
                'price' => $m->formattedPrice(),
                'sections' => $m->sections->map(fn ($sec) => [
                    'name' => $sec->name,
                    'items' => $sec->items->pluck('label')->filter()->values()->all(),
                ])->values()->all(),
            ])->all();

        return [
            'company_id' => $company->id,
            'name' => $company->name,
            'public_url' => $company->publicUrl(),
            'sections' => $sections,
            'menus' => $menus,
        ];
    }
}
