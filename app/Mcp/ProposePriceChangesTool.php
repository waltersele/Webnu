<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;

class ProposePriceChangesTool extends ProposeTool
{
    public function name(): string
    {
        return 'webnu_propose_price_changes';
    }

    public function description(): string
    {
        return 'Webnu: propone cambiar varios precios a la vez (p. ej. subir la carta un 5 %). Calcula tú los precios nuevos; crea un único borrador que la persona acepta en el panel o, si lo tiene activado, en el chat (webnu_proposals_review).';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'items' => [
                    'type' => 'array',
                    'maxItems' => 200,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'product_id' => ['type' => 'integer'],
                            'price_unit' => ['type' => 'string'],
                            'price_portion' => ['type' => ['string', 'null']],
                        ],
                        'required' => ['product_id'],
                        'additionalProperties' => false,
                    ],
                ],
                'reason' => self::reasonSchema(),
            ],
            'required' => ['company_id', 'items'],
            'additionalProperties' => false,
        ];
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        return $this->proposalResponse($principal, $this->proposals()->priceChanges(
            $company, $principal->user, array_values(array_filter((array) ($arguments['items'] ?? []), 'is_array')), $arguments['reason'] ?? null
        ));
    }
}
