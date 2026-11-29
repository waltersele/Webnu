<x-filament-panels::page>
    @php($a = $this->data())
    @php($k = $a['kpis'])

    <div class="wn-filter">
        @foreach ([7, 30, 90] as $d)
            <x-filament::button size="sm" :color="$this->days === $d ? 'primary' : 'gray'" wire:click="setDays({{ $d }})">
                {{ $d }} días
            </x-filament::button>
        @endforeach
        <span class="wn-muted">{{ $a['from']->format('d/m/Y') }} – {{ $a['to']->format('d/m/Y') }}</span>
    </div>

    @unless ($a['tables_ready'])
        <x-filament::callout color="warning" heading="Sin tablas de analítica">
            Faltan las migraciones de analítica de plataforma: solo se muestran altas y facturación.
        </x-filament::callout>
    @endunless

    <x-filament::section heading="Indicadores del periodo">
        <div class="wn-grid">
            @foreach ([
                ['Visitas landing', $k['landing_views'], 'Únicos: ' . $k['landing_uniques']],
                ['Clics en CTA', $k['cta_clicks'], null],
                ['Altas', $k['signups'], ($k['signups_delta_pct'] === null ? '' : ($k['signups_delta_pct'] >= 0 ? '+' : '') . $k['signups_delta_pct'] . ' % vs periodo anterior')],
                ['Onboarding completado', $k['onboarding_completed'], $k['onboarding_rate_pct'] . ' % de las altas'],
                ['Vistas de carta', $k['menu_views'], 'Desde QR: ' . $k['menu_views_qr']],
                ['Vistas de carta (total histórico)', $k['menu_views_lifetime'], null],
                ['Traspasos comerciales (mes)', $k['handoffs_month'], 'Convertidos: ' . $k['handoffs_converted'] . ' (' . $k['handoff_rate_pct'] . ' %)'],
            ] as [$label, $value, $hint])
                <div class="wn-kpi">
                    <div class="wn-kpi__label">{{ $label }}</div>
                    <div class="wn-kpi__value">{{ number_format((int) $value, 0, ',', '.') }}</div>
                    @if ($hint)<div class="wn-kpi__hint">{{ $hint }}</div>@endif
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <div class="wn-grid wn-grid--2">
        <x-filament::section heading="Embudo">
            @php($max = max(1, collect($a['funnel'])->max('value')))
            <table class="wn-table">
                @foreach ($a['funnel'] as $step)
                    <tr>
                        <td>{{ $step['label'] }}<div class="wn-bar" style="width: {{ max(2, round($step['value'] / $max * 100)) }}%"></div></td>
                        <td class="wn-num">{{ number_format((int) $step['value'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </table>
        </x-filament::section>

        <x-filament::section heading="Origen de las altas">
            <table class="wn-table">
                @forelse ($a['signup_sources'] as $row)
                    <tr><td>{{ $row->dimension }}</td><td class="wn-num">{{ (int) $row->total }}</td></tr>
                @empty
                    <tr><td class="wn-muted">Sin datos en el periodo.</td></tr>
                @endforelse
            </table>
        </x-filament::section>
    </div>

    @if (! empty($a['series']['labels'] ?? []))
        <x-filament::section heading="Evolución diaria">
            <div class="wn-scroll">
                <table class="wn-table">
                    <thead><tr><th>Día</th><th class="wn-num">Visitas</th><th class="wn-num">Únicos</th><th class="wn-num">Altas</th><th class="wn-num">Vistas carta</th></tr></thead>
                    <tbody>
                        @foreach (array_reverse(array_keys($a['series']['labels'])) as $i)
                            <tr>
                                <td>{{ $a['series']['labels'][$i] }}</td>
                                <td class="wn-num">{{ $a['series']['pageviews'][$i] ?? 0 }}</td>
                                <td class="wn-num">{{ $a['series']['uniques'][$i] ?? 0 }}</td>
                                <td class="wn-num">{{ $a['series']['signups'][$i] ?? 0 }}</td>
                                <td class="wn-num">{{ $a['series']['menu_views'][$i] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif

    <div class="wn-grid wn-grid--2">
        @foreach ([['Páginas más vistas', 'top_paths'], ['Referentes', 'top_referrers'], ['CTA más pulsadas', 'top_ctas']] as [$title, $key])
            <x-filament::section :heading="$title">
                <table class="wn-table">
                    @forelse ($a[$key] as $row)
                        <tr><td class="wn-mono">{{ $row->dimension }}</td><td class="wn-num">{{ (int) $row->total }}</td></tr>
                    @empty
                        <tr><td class="wn-muted">Sin datos en el periodo.</td></tr>
                    @endforelse
                </table>
            </x-filament::section>
        @endforeach

        <x-filament::section heading="Cartas más vistas">
            <table class="wn-table">
                @forelse ($a['top_companies'] as $company)
                    <tr><td>{{ $company->name }} <span class="wn-muted">/{{ $company->slug }}</span></td><td class="wn-num">{{ number_format((int) $company->menu_views, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td class="wn-muted">Sin datos.</td></tr>
                @endforelse
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
