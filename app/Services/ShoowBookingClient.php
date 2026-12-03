<?php

namespace App\Services;

use App\Company;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Envía una petición de mesa de la carta al panel de SHOOW
 * (POST /api/v1/shoow/booking-requests) con la clave del negocio.
 * El negocio la confirma a mano en SHOOW.
 */
class ShoowBookingClient
{
    public function isConnected(Company $company): bool
    {
        return filled($company->shoow_api_key);
    }

    /**
     * @param  array{name: string, phone: string, email?: ?string, date?: ?string, hour?: ?string, party_size?: ?int, notes?: ?string, locale?: ?string}  $data
     */
    public function send(Company $company, array $data): bool
    {
        if (! $this->isConnected($company) || blank($data['date'] ?? null)) {
            return false;
        }

        try {
            $response = Http::withToken((string) $company->shoow_api_key)
                ->acceptJson()
                ->timeout(8)
                ->post(rtrim((string) config('services.shoow.url'), '/').'/api/v1/shoow/booking-requests', array_filter([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? null,
                    'date' => $data['date'],
                    'time' => filled($data['hour'] ?? null) ? substr((string) $data['hour'], 0, 5) : null,
                    'party_size' => $data['party_size'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'source' => 'webnu',
                    // Idioma de la carta en la que pidió: SHOOW le escribe en ese idioma si lo tiene.
                    'locale' => filled($data['locale'] ?? null) ? substr((string) $data['locale'], 0, 5) : null,
                    'external_id' => 'webnu-'.Str::uuid(),
                ], fn ($value) => $value !== null && $value !== ''));

            if ($response->successful()) {
                return true;
            }

            Log::warning('SHOOW rechazó la solicitud de mesa', ['company_id' => $company->id, 'status' => $response->status()]);
        } catch (\Throwable $e) {
            report($e);
        }

        return false;
    }
}
