<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\McpProposal;
use App\Services\Mcp\ProposalService;
use Illuminate\Http\Request;

/** Borradores que el asistente (Claude por MCP) propone para tus cartas. Nada se aplica sin aceptar. */
class ProposalsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $pending = McpProposal::visibleTo($user)->pending()->with('company:id,name,user_id')->latest('id')->get();
        $reviewed = McpProposal::visibleTo($user)->where('status', '!=', McpProposal::PENDING)
            ->with('company:id,name')->latest('reviewed_at')->limit(20)->get();

        // «Aceptar todas» solo toca las cartas de esta persona (un superadmin ve las de todos).
        $ownPending = $pending->filter(fn ($p) => (int) optional($p->company)->user_id === (int) $user->id)->count();

        return view('admin.proposals.index', compact('pending', 'reviewed', 'ownPending'));
    }

    public function approve(Request $request, McpProposal $proposal, ProposalService $service)
    {
        $this->authorizeProposal($request, $proposal);
        if ($proposal->status !== McpProposal::PENDING) {
            return back()->with('error', 'Esta propuesta ya estaba revisada.');
        }

        return $service->approve($proposal, $request->user())
            ? back()->with('success', 'Cambio aplicado en tu carta.')
            : back()->with('error', 'No se ha aplicado: ' . $proposal->fresh()->result);
    }

    /** Aplica de una vez las pendientes de las cartas de esta persona (las más antiguas primero). Nunca las de otras cuentas. */
    public function approveAll(Request $request, ProposalService $service)
    {
        $pending = McpProposal::query()
            ->whereIn('company_id', \App\Company::where('user_id', $request->user()->id)->select('id'))
            ->pending()->oldest('id')->limit(50)->get();
        if ($pending->isEmpty()) {
            return back()->with('error', 'No hay propuestas pendientes.');
        }

        $failed = [];
        foreach ($pending as $proposal) {
            if (! $service->approve($proposal, $request->user()) && $proposal->fresh()->status !== McpProposal::APPLIED) {
                $failed[] = $proposal->title . ': ' . $proposal->fresh()->result;
            }
        }

        $applied = $pending->count() - count($failed);
        $message = $applied === 1 ? '1 cambio aplicado en tu carta.' : "{$applied} cambios aplicados en tu carta.";

        return $failed === []
            ? back()->with('success', $message)
            : back()->with('success', $message)->with('error', 'No se han aplicado: ' . implode(' · ', $failed));
    }

    public function reject(Request $request, McpProposal $proposal, ProposalService $service)
    {
        $this->authorizeProposal($request, $proposal);
        if ($proposal->status !== McpProposal::PENDING) {
            return back()->with('error', 'Esta propuesta ya estaba revisada.');
        }
        $service->reject($proposal, $request->user(), $request->input('note'));

        return back()->with('success', 'Propuesta descartada. Tu carta no ha cambiado.');
    }

    private function authorizeProposal(Request $request, McpProposal $proposal): void
    {
        abort_unless(McpProposal::visibleTo($request->user())->whereKey($proposal->id)->exists(), 404);
    }
}
