<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;

class ProposeProductCreateTool extends ProposeTool
{
    public function name(): string
    {
        return 'webnu_propose_product_create';
    }

    public function description(): string
    {
        return 'Webnu: propone añadir un plato a una sección. Crea un borrador que la persona acepta en el panel o, si lo tiene activado, en el chat (webnu_proposals_review); no cambia la carta.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'section_id' => ['type' => 'integer'],
                'product' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                        'price_unit' => ['type' => 'string'],
                        'price_portion' => ['type' => 'string'],
                        'allergens' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ],
                    'required' => ['name'],
                    'additionalProperties' => false,
                ],
                'reason' => self::reasonSchema(),
            ],
            'required' => ['company_id', 'section_id', 'product'],
            'additionalProperties' => false,
        ];
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        return $this->proposalResponse($principal, $this->proposals()->productCreate(
            $company, $principal->user, (int) ($arguments['section_id'] ?? 0), (array) ($arguments['product'] ?? []), $arguments['reason'] ?? null
        ));
    }
}
