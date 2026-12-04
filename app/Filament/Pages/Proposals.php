<?php

namespace App\Filament\Pages;

use App\McpProposal;
use App\Services\Mcp\ProposalService;
use App\User;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/** Borradores del asistente (MCP) de todos los negocios. Se aplican solo al aceptarlos. */
class Proposals extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    // Primer nivel del menú (sin grupo), justo después del inicio.
    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Propuestas';

    protected static ?string $title = 'Propuestas del asistente';

    protected static ?string $slug = 'propuestas';

    protected string $view = 'filament.pages.proposals';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = McpProposal::pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function pending(): Collection
    {
        return McpProposal::pending()->with(['company:id,name', 'proposer:id,name,email'])->latest('id')->limit(100)->get();
    }

    public function reviewed(): Collection
    {
        return McpProposal::where('status', '!=', McpProposal::PENDING)->with(['company:id,name', 'reviewer:id,name'])->latest('reviewed_at')->limit(30)->get();
    }

    public function approve(int $id): void
    {
        $proposal = McpProposal::find($id);
        if (! $proposal || $proposal->status !== McpProposal::PENDING) {
            Notification::make()->title('Esta propuesta ya estaba revisada.')->warning()->send();

            return;
        }
        app(ProposalService::class)->approve($proposal, auth()->user())
            ? Notification::make()->title('Cambio aplicado.')->success()->send()
            : Notification::make()->title('No se ha aplicado')->body($proposal->fresh()->result)->danger()->send();
    }

    public function reject(int $id): void
    {
        $proposal = McpProposal::find($id);
        if (! $proposal || $proposal->status !== McpProposal::PENDING) {
            Notification::make()->title('Esta propuesta ya estaba revisada.')->warning()->send();

            return;
        }
        app(ProposalService::class)->reject($proposal, auth()->user());
        Notification::make()->title('Propuesta descartada.')->send();
    }
}
