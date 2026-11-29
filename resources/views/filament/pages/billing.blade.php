<x-filament-panels::page>
    @unless ($this->stripeConfigured())
        <x-filament::callout color="warning" heading="Stripe no está configurado">
            Añade las claves de Stripe en Configuración antes de crear precios.
        </x-filament::callout>
    @endunless

    <x-filament::section heading="Catálogo" description="Importes sin IVA. Cambiar un importe no afecta a las suscripciones existentes.">
        <div class="wn-scroll">
            <table class="wn-table">
                <thead>
                    <tr><th>Producto</th><th class="wn-num">Importe</th><th>Price ID</th><th>Suscripción</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($this->catalog() as $row)
                        <tr>
                            <td>{{ $row['label'] ?? $row['key'] }}<div class="wn-muted">{{ $row['interval'] ?? '' }}</div></td>
                            <td class="wn-num">{{ $row['display_amount'] }}</td>
                            <td class="wn-mono">
                                @if ($row['configured'])
                                    {{ $row['price_id'] }}
                                @else
                                    <x-filament::badge color="warning">Sin crear</x-filament::badge>
                                @endif
                            </td>
                            <td class="wn-mono">{{ $row['subscription_name'] ?? '—' }}</td>
                            <td class="wn-num">
                                @if ($row['configured'])
                                    {{ ($this->recreatePriceAction)(['key' => $row['key']]) }}
                                @else
                                    {{ ($this->createPriceAction)(['key' => $row['key']]) }}
                                @endif
                                {{ ($this->editAmountAction)(['key' => $row['key']]) }}
                                {{ ($this->editPriceIdAction)(['key' => $row['key']]) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

</x-filament-panels::page>
