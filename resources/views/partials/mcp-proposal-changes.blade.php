{{-- Tabla antes/después de un borrador del MCP. Uso: @include('partials.mcp-proposal-changes', ['proposal' => $p]) --}}
@php($rows = $proposal->changes())
<table class="wn-proposal-table" style="width:100%;border-collapse:collapse;font-size:.875rem">
    <thead>
        <tr>
            <th style="text-align:left;padding:.35rem .5rem;border-bottom:1px solid rgba(127,127,127,.25)">Qué</th>
            <th style="text-align:left;padding:.35rem .5rem;border-bottom:1px solid rgba(127,127,127,.25)">Ahora</th>
            <th style="text-align:left;padding:.35rem .5rem;border-bottom:1px solid rgba(127,127,127,.25)">Propuesto</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as [$what, $before, $after])
            <tr>
                <td style="padding:.35rem .5rem;vertical-align:top;font-weight:600">{{ $what }}</td>
                <td style="padding:.35rem .5rem;vertical-align:top;opacity:.7">{{ $before ?? '—' }}</td>
                <td style="padding:.35rem .5rem;vertical-align:top">{{ $after ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
