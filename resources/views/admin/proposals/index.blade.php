@extends('admin.layout')

@section('page_title', 'Propuestas')
@section('page_subtitle', auth()->user()?->ai_apply_from_chat
    ? 'Cambios que te propone el asistente para tu carta. No se aplica nada hasta que lo aceptas, aquí o diciéndole «sí» en el chat.'
    : 'Cambios que te propone el asistente para tu carta. No se aplica nada hasta que lo aceptas aquí.')

@section('content')
<div class="wn-proposals-page">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if (($ownPending ?? 0) > 1)
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <span class="text-muted small">{{ $ownPending }} cambios pendientes</span>
            <form method="POST" action="{{ route('admin.proposals.approve-all') }}" onsubmit="this.querySelector('button').disabled = true">
                @csrf
                <button type="submit" class="btn btn-primary"><i class="ti ti-checks me-1"></i> Aceptar todas</button>
            </form>
        </div>
    @endif

    @forelse ($pending as $p)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div>
                        <span class="badge bg-label-primary me-1">{{ $p->typeLabel() }}</span>
                        <strong>{{ $p->title }}</strong>
                        <div class="text-muted small">{{ $p->company?->name }} · {{ $p->created_at?->diffForHumans() }}</div>
                    </div>
                </div>
                @if ($p->reason)
                    <p class="small mb-2"><span class="text-muted">Motivo:</span> {{ $p->reason }}</p>
                @endif
                @include('partials.mcp-proposal-changes', ['proposal' => $p])
                <div class="d-flex gap-2 mt-3">
                    <form method="POST" action="{{ route('admin.proposals.approve', $p) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check me-1"></i> Aceptar y aplicar</button>
                    </form>
                    <form method="POST" action="{{ route('admin.proposals.reject', $p) }}">
                        @csrf
                        <button type="submit" class="btn btn-label-secondary btn-sm">Descartar</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-muted">
                No tienes propuestas pendientes. Cuando le pidas cambios al asistente (ChatGPT, Claude o Gemini), te esperarán aquí{{ auth()->user()?->ai_apply_from_chat ? ' (o los aceptas diciéndole «sí» en el chat)' : '' }}.
                <a href="{{ route('admin.ai-assistant') }}#modo">Cómo aceptas los cambios</a>
            </div>
        </div>
    @endforelse

    @if ($reviewed->isNotEmpty())
        <h2 class="h6 mt-4 mb-2">Revisadas</h2>
        <div class="card border-0 shadow-sm">
            <ul class="list-group list-group-flush">
                @foreach ($reviewed as $p)
                    <li class="list-group-item d-flex justify-content-between gap-2 small">
                        <span>{{ $p->title }} <span class="text-muted">· {{ $p->company?->name }}</span></span>
                        <span class="text-nowrap">
                            @switch($p->status)
                                @case('applied') <span class="text-success">Aplicada</span> @break
                                @case('rejected') <span class="text-muted">Descartada</span> @break
                                @default <span class="text-danger" title="{{ $p->result }}">No aplicada</span>
                            @endswitch
                            · {{ $p->reviewed_at?->format('d/m H:i') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
