<?php

namespace App\Mcp;

use App\Company;
use App\McpProposal;
use Colorful\Saas\Contracts\McpTool;
use Colorful\Saas\Modules\Mcp\McpPrincipal;

/** Estado de los borradores: para saber si ya se aceptaron. */
class ProposalsListTool implements McpTool
{
    use RequiresPaidPlan;

    public function name(): string
    {
        return 'webnu_proposals_list';
    }

    public function description(): string
    {
        return 'Webnu: borradores propuestos y su estado (pendiente, aplicada, rechazada o no aplicada, con el motivo).';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'company_id' => ['type' => 'integer'],
                'status' => ['type' => 'string', 'enum' => ['pending', 'applied', 'rejected', 'failed']],
            ],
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

        $query = McpProposal::query()->with('company:id,name')->latest('id');
        if (! $principal->seesAllAccounts()) {
            $accounts = array_map('intval', array_filter($principal->accounts ?? [], fn ($id) => $principal->allowsAccount((string) $id)));
            $query->whereIn('company_id', Company::whereIn('user_id', $accounts)->select('id'));
        }
        if (isset($arguments['company_id'])) {
            $query->where('company_id', (int) $arguments['company_id']);
        }
        if (isset($arguments['status'])) {
            $query->where('status', (string) $arguments['status']);
        }

        return ['proposals' => $query->limit(50)->get()->map(fn (McpProposal $p) => [
            'proposal_id' => $p->id,
            'company' => $p->company?->name,
            'type' => $p->type,
            'title' => $p->title,
            'status' => $p->status,
            'result' => $p->result,
            'created_at' => $p->created_at?->toIso8601String(),
            'reviewed_at' => $p->reviewed_at?->toIso8601String(),
        ])->all()];
    }
}
