<x-filament-panels::page>
    @php($a = $this->data())
    @php($f = $a['funnel'])
    @php($usd = fn ($v, $dec = 2) => $v === null ? '—' : number_format((float) $v, $dec, ',', '.') . ' $')

    <div class="wn-filter">
        @foreach ([7, 30, 90] as $d)
            <x-filament::button size="sm" :color="$this->days === $d ? 'primary' : 'gray'" wire:click="setDays({{ $d }})">
                {{ $d }} días
            </x-filament::button>
        @endforeach
        <span class="wn-muted">Desde {{ $a['from']->format('d/m/Y') }} · importes estimados en dólares con los precios de Ajustes → «Gasto de IA»</span>
    </div>

    @unless ($a['ready'])
        <x-filament::callout color="warning" heading="Falta la tabla de gasto">
            Ejecuta las migraciones para empezar a registrar el gasto de IA.
        </x-filament::callout>
    @endunless

    @php($r = $a['roi'])
    @php($eur = fn ($v, $dec = 2) => $v === null ? '—' : number_format((float) $v, $dec, ',', '.') . ' €')
    @php($pct = fn ($n, $d) => $d ? round($n / $d * 100, 1) . ' %' : '—')
    <x-filament::section heading="ROI de «Tu carta en 1 minuto»" description="Cartas montadas en el periodo y lo que pagan hoy al mes esas cuentas (precio de su plan). La prueba gratis dura {{ (int) config('plans.trial_days', 14) }} días: los pagos llegan después.">
        <table class="wn-table">
            <thead><tr><th>Paso</th><th class="wn-num">Personas</th><th class="wn-num">Del paso anterior</th><th class="wn-num">De las visitas</th></tr></thead>
            @php($steps = [['Visitas a la página', $r['visits']], ['Buscan su restaurante', $r['searches']], ['Ven su carta montada', $r['menus']], ['Se la quedan (cuenta)', $r['claimed']], ['Pagan', $r['paying']]])
            @foreach ($steps as $i => [$label, $value])
                <tr>
                    <td>{{ $label }}</td>
                    <td class="wn-num">{{ number_format($value, 0, ',', '.') }}</td>
                    <td class="wn-num">{{ $i ? $pct($value, $steps[$i - 1][1]) : '' }}</td>
                    <td class="wn-num">{{ $i ? $pct($value, $r['visits']) : '' }}</td>
                </tr>
            @endforeach
        </table>
        <div class="wn-grid" style="margin-top: 1rem">
            @foreach ([
                ['Cuota mensual de estas cuentas', $eur($r['mrr_eur']), $r['paying'] . ' cuentas de pago'],
                ['Gasto de IA del periodo', $eur($r['cost_eur']), $usd($f['cost']) . ' · 1 $ ≈ ' . number_format($r['usd_to_eur'], 2, ',', '.') . ' € (Ajustes)'],
                ['ROI a 12 meses', $r['roi_year_pct'] === null ? '—' : number_format($r['roi_year_pct'], 0, ',', '.') . ' %', '(12 cuotas − gasto) / gasto, si siguen pagando'],
                ['Se recupera en', $r['months_to_recover'] === null ? '—' : number_format($r['months_to_recover'] * 30, 0, ',', '.') . ' días', 'Coste por cliente de pago: ' . $eur($r['cost_per_paying_eur'])],
            ] as [$label, $value, $hint])
                <div class="wn-kpi">
                    <div class="wn-kpi__label">{{ $label }}</div>
                    <div class="wn-kpi__value">{{ $value }}</div>
                    @if ($hint)<div class="wn-kpi__hint">{{ $hint }}</div>@endif
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Resumen">
        <div class="wn-grid">
            @foreach ([
                ['Gasto total del periodo', $usd($a['total']), null],
                ['Hoy, «Tu carta en 1 minuto»', $usd($a['today_public'], 3), $a['budget'] > 0 ? 'Tope diario: ' . $usd($a['budget']) : 'Sin tope diario'],
                ['Cartas montadas', number_format($f['built'], 0, ',', '.'), 'Búsquedas: ' . $f['searches'] . ' · fotos/PDF: ' . $f['photos']],
                ['Cartas reclamadas', number_format($f['claimed'], 0, ',', '.'), $f['built'] ? round($f['claimed'] / $f['built'] * 100) . ' % de las montadas' : null],
                ['Coste por carta montada', $usd($f['cost_per_menu'], 3), null],
                ['Coste por carta reclamada', $usd($f['cost_per_claim'], 3), 'Gasto de «Tu carta en 1 minuto»: ' . $usd($f['cost'])],
            ] as [$label, $value, $hint])
                <div class="wn-kpi">
                    <div class="wn-kpi__label">{{ $label }}</div>
                    <div class="wn-kpi__value">{{ $value }}</div>
                    @if ($hint)<div class="wn-kpi__hint">{{ $hint }}</div>@endif
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Por función">
        <table class="wn-table">
            <thead><tr><th>Función</th><th class="wn-num">Llamadas</th><th class="wn-num">Tokens entrada</th><th class="wn-num">Tokens salida</th><th class="wn-num">Por llamada</th><th class="wn-num">Total</th></tr></thead>
            @forelse ($a['by_feature'] as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="wn-num">{{ number_format($row['calls'], 0, ',', '.') }}</td>
                    <td class="wn-num">{{ number_format($row['input_tokens'], 0, ',', '.') }}</td>
                    <td class="wn-num">{{ number_format($row['output_tokens'], 0, ',', '.') }}</td>
                    <td class="wn-num">{{ $usd($row['per_call'], 4) }}</td>
                    <td class="wn-num">{{ $usd($row['cost'], 3) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="wn-muted">Sin llamadas en el periodo.</td></tr>
            @endforelse
        </table>
    </x-filament::section>

    <x-filament::section heading="Por día">
        <table class="wn-table">
            <thead><tr><th>Día</th><th class="wn-num">«Tu carta en 1 minuto»</th><th class="wn-num">Total</th></tr></thead>
            @foreach ($a['daily'] as $day => $row)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }}</td>
                    <td class="wn-num">{{ $usd($row['public'], 3) }}</td>
                    <td class="wn-num">{{ $usd($row['all'], 3) }}</td>
                </tr>
            @endforeach
        </table>
    </x-filament::section>
</x-filament-panels::page>
