<x-filament-panels::page>
    <x-filament::section heading="Pendientes" description="Lo que el asistente propone por MCP. Nada cambia en la carta hasta que se acepta.">
        @forelse ($this->pending() as $p)
            <div style="padding:1rem 0;border-bottom:1px solid rgba(127,127,127,.2)">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem;margin-bottom:.5rem">
                    <div>
                        <x-filament::badge style="display:inline-flex">{{ $p->typeLabel() }}</x-filament::badge>
                        <strong>{{ $p->title }}</strong>
                        <div class="wn-muted" style="font-size:.8rem">
                            {{ $p->company?->name }} · {{ $p->proposer?->email ?? 'sin usuario' }} · {{ $p->created_at?->diffForHumans() }}
                        </div>
                    </div>
                    <div style="display:flex;gap:.5rem">
                        <x-filament::button size="sm" color="success" wire:click="approve({{ $p->id }})" wire:loading.attr="disabled">Aceptar y aplicar</x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="reject({{ $p->id }})" wire:loading.attr="disabled">Descartar</x-filament::button>
                    </div>
                </div>
                @if ($p->reason)
                    <p style="font-size:.85rem;margin:.25rem 0 .5rem"><span class="wn-muted">Motivo:</span> {{ $p->reason }}</p>
                @endif
                @include('partials.mcp-proposal-changes', ['proposal' => $p])
            </div>
        @empty
            <p class="wn-muted">No hay propuestas pendientes.</p>
        @endforelse
    </x-filament::section>

    @php($reviewed = $this->reviewed())
    @if ($reviewed->isNotEmpty())
        <x-filament::section heading="Revisadas">
            <div class="wn-scroll">
                <table class="wn-table">
                    <thead><tr><th>Propuesta</th><th>Negocio</th><th>Estado</th><th>Revisó</th><th>Fecha</th></tr></thead>
                    <tbody>
                        @foreach ($reviewed as $p)
                            <tr>
                                <td>{{ $p->title }}</td>
                                <td>{{ $p->company?->name }}</td>
                                <td>
                                    @switch($p->status)
                                        @case('applied') Aplicada @break
                                        @case('rejected') Descartada @break
                                        @default No aplicada<div class="wn-muted">{{ $p->result }}</div>
                                    @endswitch
                                </td>
                                <td>{{ $p->reviewer?->name }}</td>
                                <td>{{ $p->reviewed_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
