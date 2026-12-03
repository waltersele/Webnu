<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;

class ProposeSectionTool extends ProposeTool
{
    public function name(): string
    {
        return 'webnu_propose_section';
    }

    public function description(): string
    {
        return 'Webnu: propone crear, renombrar, mostrar u ocultar una sección de la carta. Crea un borrador; no borra nada.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'action' => ['type' => 'string', 'enum' => ['create', 'rename', 'enable', 'disable']],
                'section_id' => ['type' => 'integer', 'description' => 'Obligatorio salvo para create.'],
                'name' => ['type' => 'string', 'description' => 'Para create y rename.'],
                'reason' => self::reasonSchema(),
            ],
            'required' => ['company_id', 'action'],
            'additionalProperties' => false,
        ];
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        $this->assertPaidPlan($principal);

        $company = $this->company($arguments, $principal);

        return $this->proposalResponse($principal, $this->proposals()->sectionChange(
            $company, $principal->user, (string) ($arguments['action'] ?? ''),
            isset($arguments['section_id']) ? (int) $arguments['section_id'] : null,
            $arguments['name'] ?? null, $arguments['reason'] ?? null
        ));
    }
}
