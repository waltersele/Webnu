<x-filament-panels::page>
    @if ($this->isConfirmed(app(\Colorful\Saas\Modules\Admin\Support\TwoFactorAuthentication::class)))
        <p>{{ __('saas::panel.two_factor.enabled') }}</p>

        <form wire:submit="disableTwoFactor">
            <x-filament::input.wrapper>
                <x-filament::input
                    type="text"
                    wire:model="verificationCode"
                    placeholder="{{ __('saas::panel.two_factor.code_placeholder') }}"
                    autocomplete="one-time-code"
                />
            </x-filament::input.wrapper>

            <x-filament::button type="submit" class="mt-4">
                {{ __('saas::panel.two_factor.disable') }}
            </x-filament::button>
        </form>
    @else
        <p>{{ __('saas::panel.two_factor.intro') }}</p>

        @if ($manualSecret === null)
            <x-filament::button wire:click="startSetup" class="mt-4">
                {{ __('saas::panel.two_factor.start') }}
            </x-filament::button>
        @else
            {{-- Webnu: QR hasta que el núcleo lo traiga (colorboilerplate #231). Entonces se borra este override. --}}
            @if ($otpauthUrl)
                <p class="mt-4 text-sm">Escanea este código QR con tu app de autenticación (Google Authenticator, Microsoft Authenticator…).</p>
                <img src="{{ \App\Support\QrSvg::dataUri($otpauthUrl, 6) }}" alt="Código QR para la app de autenticación" width="220" height="220" class="mt-3 rounded-lg bg-white p-3" data-testid="two-factor-qr">
            @endif

            <p class="mt-4 text-sm">¿No puedes escanearlo? Introduce esta clave a mano en la app (tipo: basada en el tiempo):</p>
            <p class="mt-1 font-mono text-sm break-all select-all">{{ $manualSecret }}</p>

            <form wire:submit="confirmSetup" class="mt-6">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="text"
                        wire:model="verificationCode"
                        placeholder="{{ __('saas::panel.two_factor.code_placeholder') }}"
                        autocomplete="one-time-code"
                    />
                </x-filament::input.wrapper>

                <x-filament::button type="submit" class="mt-4">
                    {{ __('saas::panel.two_factor.confirm') }}
                </x-filament::button>
            </form>
        @endif
    @endif

    @if (! empty($recoveryCodes))
        <div class="mt-8">
            <p>{{ __('saas::panel.two_factor.recovery_intro') }}</p>
            <ul class="mt-2 list-disc pl-6 font-mono text-sm">
                @foreach ($recoveryCodes as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</x-filament-panels::page>