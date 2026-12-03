<?php

namespace App\Mcp;

use App\Company;
use Colorful\Saas\Contracts\McpTool;
use Colorful\Saas\Modules\Mcp\McpPrincipal;

/**
 * Cartas (negocios) de las cuentas que ve la credencial: para que un restaurante consulte
 * su propia carta desde Claude. Filtra siempre por el principal.
 */
class MyMenusTool implements McpTool
{
    use RequiresPaidPlan;

    public function name(): string
    {
        return 'webnu_menus_list';
    }

    public function description(): string
    {
        return 'Webnu: cartas de tus negocios con estado (publicada o no), URL pública, idiomas, número de secciones y platos y vistas.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['account' => ['type' => 'string']], 'additionalProperties' => false];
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

        $query = Company::query()->withCount('sections')->orderBy('name');

        if (isset($arguments['account'])) {
            $query->where('user_id', (int) $principal->account($arguments['account']));
        } elseif (! $principal->seesAllAccounts()) {
            $query->whereIn('user_id', array_map('intval', array_filter(
                $principal->accounts ?? [],
                fn (string $id) => $principal->allowsAccount($id)
            )));
        } else {
            $query->limit((int) config('saas.mcp.max_rows', 50));
        }

        $menus = $query->limit((int) config('saas.mcp.max_rows', 50))->get()->map(fn (Company $c) => [
            'company_id' => $c->id,
            'account_id' => (string) $c->user_id,
            'name' => $c->name,
            'public_url' => $c->publicUrl(),
            'published' => (bool) $c->enabled,
            'template' => $c->template,
            'default_locale' => $c->default_locale,
            'locales' => array_values((array) ($c->enabled_locales ?? [])),
            'sections' => (int) $c->sections_count,
            'products' => (int) \App\Product::whereIn('section_id', $c->sections()->pluck('id'))->count(),
            'menu_views' => (int) ($c->menu_views ?? 0),
        ])->all();

        return ['menus' => $menus];
    }
}
