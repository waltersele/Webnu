<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Borrador propuesto por un asistente (MCP). Solo se aplica cuando una persona lo acepta. */
class McpProposal extends Model
{
    public const PENDING = 'pending';
    public const APPLIED = 'applied';
    public const REJECTED = 'rejected';
    public const FAILED = 'failed';

    public const TYPE_LABELS = [
        'product_update' => 'Cambiar plato',
        'product_create' => 'Añadir plato',
        'price_changes' => 'Cambiar precios',
        'section' => 'Sección',
        'menu_create' => 'Crear menú',
    ];

    protected $fillable = ['company_id', 'proposed_by', 'type', 'title', 'reason', 'payload', 'snapshot', 'status', 'reviewed_by', 'reviewed_at', 'result'];

    protected $casts = [
        'payload' => 'array',
        'snapshot' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }

    /** Lo que ve cada persona: el superadmin, todo; el dueño, lo de sus negocios. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isSuperAdmin()
            ? $query
            : $query->whereIn('company_id', Company::where('user_id', $user->id)->select('id'));
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    /**
     * Cambios en filas legibles: [qué, antes, después].
     *
     * @return list<array{0: string, 1: ?string, 2: ?string}>
     */
    public function changes(): array
    {
        return app(\App\Services\Mcp\ProposalService::class)->describe($this);
    }
}
