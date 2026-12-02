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
        $pending = McpProposal::visibleTo($user)->pending()->with('company:id,name')->latest('id')->get();
        $reviewed = McpProposal::visibleTo($user)->where('status', '!=', McpProposal::PENDING)
            ->with('company:id,name')->latest('reviewed_at')->limit(20)->get();

        return view('admin.proposals.index', compact('pending', 'reviewed'));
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
