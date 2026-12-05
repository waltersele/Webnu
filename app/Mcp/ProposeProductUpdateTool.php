<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;

class ProposeProductUpdateTool extends ProposeTool
{
    public function name(): string
    {
        return 'webnu_propose_product_update';
    }

    public function description(): string
    {
        return 'Webnu: propone cambiar un plato (nombre, descripción, precio, precio de ración, visible, alérgenos). Crea un borrador que la persona acepta en el panel o, si lo tiene activado, en el chat (webnu_proposals_review); no cambia la carta. Usa webnu_menu_detail para los ids.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'product_id' => ['type' => 'integer'],
                'changes' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'description' => ['type' => ['string', 'null']],
                        'price_unit' => ['type' => 'string', 'description' => 'Precio, p. ej. «12,50».'],
                        'price_portion' => ['type' => ['string', 'null']],
                        'enabled' => ['type' => 'boolean'],
                        'allergens' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Lista completa de alérgenos (sustituye a la actual).'],
                    ],
                    'additionalProperties' => false,
                ],
                'reason' => self::reasonSchema(),
            ],
            'required' => ['company_id', 'product_id', 'changes'],
            'additionalProperties' => false,
        ];
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        return $this->proposalResponse($principal, $this->proposals()->productUpdate(
            $company, $principal->user, (int) ($arguments['product_id'] ?? 0), (array) ($arguments['changes'] ?? []), $arguments['reason'] ?? null
        ));
    }
}
