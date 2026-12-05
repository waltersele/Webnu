<?php

namespace App\Mcp;

use App\Company;
use Colorful\Saas\Modules\Mcp\McpPrincipal;

/** Comprueba que el negocio pedido es de una cuenta que la credencial puede ver. */
trait ResolvesCompany
{
    protected function company(array $arguments, McpPrincipal $principal): Company
    {
        $company = Company::find((int) ($arguments['company_id'] ?? 0));
        if (! $company || ! ($principal->seesAllAccounts() || $principal->allowsAccount((string) $company->user_id))) {
            throw new \InvalidArgumentException('No tienes acceso a ese negocio. Usa webnu_menus_list para ver los tuyos.');
        }

        return $company;
    }

    protected function proposalResponse(McpPrincipal $principal, \App\McpProposal $proposal): array
    {
        return [
            'proposal_id' => $proposal->id,
            'status' => 'pending',
            'title' => $proposal->title,
            'changes' => array_map(fn ($r) => ['what' => $r[0], 'before' => $r[1], 'after' => $r[2]], $proposal->changes()),
            'note' => $this->canApplyFromChat($principal)
                ? 'Es un borrador: la carta NO ha cambiado todavía. Enseña el cambio a la persona y pregúntale si lo aplica. '
                    . 'Si dice que sí, llama a webnu_proposals_review con action=apply y este proposal_id. '
                    . 'También puede aceptarlo en el panel de Webnu (Propuestas).'
                : 'Es un borrador: la carta NO ha cambiado. Esta cuenta tiene elegido «solo propuestas»: tú no puedes aplicarlo. '
                    . 'Enséñale el cambio y dile que lo acepte en el panel de Webnu, con el enlace review_url.',
            'apply_from_chat' => $this->canApplyFromChat($principal),
            'review_url' => url($principal->superAdmin ? '/panel/propuestas' : '/admin/propuestas'),
        ];
    }

    /** El cliente decide en Webnu → Asistente IA si se aplica diciendo «sí» en el chat. */
    protected function canApplyFromChat(McpPrincipal $principal): bool
    {
        // Quien ve todas las cuentas no decide por los clientes: se mira en cada propuesta (ReviewProposalsTool).
        return $principal->user instanceof \App\User && ! $principal->seesAllAccounts() && (bool) $principal->user->ai_apply_from_chat;
    }
}
