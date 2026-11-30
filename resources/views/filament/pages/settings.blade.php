<x-filament-panels::page>
    <p style="margin-bottom: 1rem;">Claves e integraciones (correo, contacto, Stripe, Gemini, Google, TVPik, medición, Resend…): <a href="{{ url('/panel/ajustes') }}" style="text-decoration: underline;">Ajustes</a>.</p>
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 1.5rem;">
            <x-filament::button type="submit" icon="heroicon-o-check">Guardar marca</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
