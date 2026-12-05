@extends('admin.layout')

@section('page_title', 'Asistente IA')
@section('page_subtitle', 'Cambia tu carta hablando con Claude, ChatGPT o Gemini. Tú apruebas cada cambio.')

@section('content')
<div class="wn-ai-admin" style="max-width:780px;margin-left:0;margin-right:auto">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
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
                <li>El asistente te enseña cada cambio. Lo aceptas en <a href="{{ route('admin.proposals.index') }}">Propuestas</a> o, si lo activas abajo, diciéndole <strong>«sí»</strong> en el chat. Nada se publica sin tu visto bueno.</li>
            </ol>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" id="modo">
        <div class="card-body">
            <h5 class="mb-1">Cómo aceptas los cambios</h5>
            <p class="text-muted small mb-3">Lo puedes cambiar cuando quieras.</p>
            <form method="POST" action="{{ route('admin.ai-assistant.mode') }}" data-wn-ai-mode>
                @csrf
                @method('PUT')
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="mode" value="proposals" id="ai-mode-proposals" @checked(! $applyFromChat)>
                    <label class="form-check-label" for="ai-mode-proposals">
                        <strong>Solo propuestas</strong>
                        <span class="d-block text-muted small">El asistente prepara los cambios y te esperan en Propuestas. Los aceptas tú en el panel.</span>
                    </label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="mode" value="chat" id="ai-mode-chat" @checked($applyFromChat)>
                    <label class="form-check-label" for="ai-mode-chat">
                        <strong>Aplicar desde el chat</strong>
                        <span class="d-block text-muted small">El asistente te enseña el cambio y lo aplica cuando le dices «sí». También siguen en Propuestas.</span>
                    </label>
                </div>
                <div class="alert alert-warning small mb-3" data-wn-ai-mode-warning @if(! $applyFromChat) hidden @endif>
                    <strong>Atención:</strong> con esta opción, tu carta publicada cambia en cuanto le dices «sí» al asistente, sin pasar por el panel. Revisa bien el cambio que te enseña (antes y después) antes de contestar.
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </form>
        </div>
    </div>
    <script>
        (function () {
            var form = document.querySelector('[data-wn-ai-mode]');
            if (!form) return;
            var warning = form.querySelector('[data-wn-ai-mode-warning]');
            form.addEventListener('change', function () {
                warning.hidden = !document.getElementById('ai-mode-chat').checked;
            });
        })();
    </script>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            @include('asistente-ia.partials.guide', ['mcpUrl' => $mcpUrl])
        </div>
    </div>

    <p class="text-muted small">Guía completa con preguntas frecuentes: <a href="{{ route('ai-assistant.show') }}" target="_blank" rel="noopener">webnu.es/asistente-ia</a></p>
</div>
@endsection
