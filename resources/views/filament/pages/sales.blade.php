<x-filament-panels::page>
    @php($m = $this->metrics())
    <x-filament::section>
        <div class="wn-grid">
            <div class="wn-kpi"><div class="wn-kpi__label">Envíos totales</div><div class="wn-kpi__value">{{ $m['total'] }}</div></div>
            <div class="wn-kpi"><div class="wn-kpi__label">Envíos este mes</div><div class="wn-kpi__value">{{ $m['month'] }}</div></div>
            <div class="wn-kpi"><div class="wn-kpi__label">Comerciales</div><div class="wn-kpi__value">{{ $this->reps()->count() }}</div></div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Comerciales">
        <div class="wn-scroll">
            <table class="wn-table">
                <thead><tr><th>Comercial</th><th class="wn-num">Visitas activas</th><th class="wn-num">Envíos</th><th>Alta</th><th></th></tr></thead>
                <tbody>
                    @forelse ($this->reps() as $rep)
                        <tr>
                            <td>{{ $rep->name }}<div class="wn-muted">{{ $rep->email }}</div></td>
                            <td class="wn-num">{{ $rep->active_visits_count }}</td>
                            <td class="wn-num">{{ $rep->handoffs_count }}</td>
                            <td>{{ optional($rep->created_at)->format('d/m/Y') }}</td>
                            <td class="wn-num">
                                {{ ($this->resendAccessAction)(['user' => $rep->id]) }}
                                {{ ($this->revokeRepAction)(['user' => $rep->id]) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td class="wn-muted" colspan="5">No hay comerciales. Usa «Añadir comercial».</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
