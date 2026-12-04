@extends('admin.layout')

@section('page_title', 'Asistente IA')
@section('page_subtitle', 'Cambia tu carta hablando con Claude, ChatGPT o Gemini. Tú apruebas cada cambio.')

@section('content')
<div class="wn-ai-admin" style="max-width:780px;margin-left:0;margin-right:auto">
    @if ($hasPaidPlan)
        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span><strong>Listo para conectar.</strong> Tu plan incluye el asistente de IA.</span>
            <a href="{{ route('admin.proposals.index') }}" class="btn btn-sm btn-outline-success" style="text-transform:none">Ver mis propuestas</a>
        </div>
    @else
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span><strong>Disponible en Pro y Plus.</strong> Mejora tu plan para conectar tu carta con tu IA.</span>
            <a href="{{ route('admin.billing') }}" class="btn btn-sm btn-warning" style="text-transform:none">Mejorar mi plan</a>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="mb-2">Cómo funciona</h5>
            <ol class="mb-0 ps-3">
                <li class="mb-1">Conectas Webnu a tu asistente con la dirección de abajo y entras con tu cuenta.</li>
                <li class="mb-1">Le pides cambios: «sube los cafés 50 céntimos», «añade la tarta de queso a Postres», «crea la carta de Navidad».</li>
                <li>El asistente te enseña cada cambio y te pregunta si lo aplica: dile <strong>«sí»</strong> en el chat y queda publicado. Si prefieres, también los tienes en <a href="{{ route('admin.proposals.index') }}">Propuestas</a>. Nada se publica sin tu sí.</li>
            </ol>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            @include('asistente-ia.partials.guide', ['mcpUrl' => $mcpUrl])
        </div>
    </div>

    <p class="text-muted small">Guía completa con preguntas frecuentes: <a href="{{ route('ai-assistant.show') }}" target="_blank" rel="noopener">webnu.es/asistente-ia</a></p>
</div>
@endsection
