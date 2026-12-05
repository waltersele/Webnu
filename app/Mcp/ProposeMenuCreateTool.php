<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;

class ProposeMenuCreateTool extends ProposeTool
{
    public function name(): string
    {
        return 'webnu_propose_menu_create';
    }

    public function description(): string
    {
        return 'Webnu: propone un menú de precio cerrado (menú del día, degustación…) con sus apartados y platos. Crea un borrador que la persona acepta en el panel o, si lo tiene activado, en el chat (webnu_proposals_review).';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'menu' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'price' => ['type' => 'string', 'description' => 'Precio por persona, p. ej. «15,00».'],
                        'subtitle' => ['type' => 'string'],
                        'includes' => ['type' => 'string', 'description' => 'Qué incluye: pan, bebida, postre o café…'],
                        'sections' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string', 'description' => 'Primeros, Segundos, Postres…'],
                                    'items' => ['type' => 'array', 'items' => ['type' => 'string']],
                                ],
                                'required' => ['name', 'items'],
                            ],
                        ],
                    ],
                    'required' => ['name', 'sections'],
                ],
                'reason' => self::reasonSchema(),
            ],
            'required' => ['company_id', 'menu'],
            'additionalProperties' => false,
        ];
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        return $this->proposalResponse($principal, $this->proposals()->menuCreate(
            $company, $principal->user, (array) ($arguments['menu'] ?? []), $arguments['reason'] ?? null
        ));
    }
}
