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
    /** Motivo del último rechazo por reglas del restaurante (party_too_large, too_soon, too_far) y sus límites. */
    private ?array $rejection = null;

    /** @var array{status: string, payment_url: ?string}|null */
    private ?array $result = null;

    /**
     * Qué ha hecho SHOOW con la última petición: pending (solicitud), confirmed (reserva automática)
     * o awaiting_payment (reserva a la espera de la señal, con payment_url).
     *
     * @return array{status: string, payment_url: ?string}|null
     */
    public function result(): ?array
    {
        return $this->result;
    }

    /** @return array{reason: string, limits: array<string, mixed>}|null */
    public function rejection(): ?array
    {
        return $this->rejection;
    }

    public function isConnected(Company $company): bool
    {
        return filled($company->shoow_api_key);
    }

    /**
     * Horas con hueco en SHOOW para esa fecha y grupo (GET /api/v1/shoow/availability).
     * Solo lectura. Devuelve null si no hay conexión o SHOOW no responde: la carta
     * vuelve entonces al campo de hora libre.
     *
     * @return array{open: bool, times: list<string>, reason: ?string, limits: array<string, mixed>}|null
     */
    public function availability(Company $company, string $date, ?int $partySize = null): ?array
    {
        if (! $this->isConnected($company)) {
            return null;
        }

        try {
            $response = Http::withToken((string) $company->shoow_api_key)
                ->acceptJson()
                ->timeout(4)
                ->get(rtrim((string) config('services.shoow.url'), '/').'/api/v1/shoow/availability', array_filter([
                    'date' => $date,
                    'party_size' => $partySize,
                ], fn ($value) => $value !== null));

            if ($response->successful() && is_array($response->json('times'))) {
                return [
                    'reason' => is_string($response->json('reason')) ? $response->json('reason') : null,
                    'limits' => is_array($response->json('limits')) ? $response->json('limits') : [],
                    'open' => (bool) $response->json('open'),
                    'times' => array_values(array_filter($response->json('times'), fn ($time) => is_string($time) && preg_match('/^\d{2}:\d{2}$/', $time) === 1)),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /**
     * @param  array{name: string, phone: string, email?: ?string, date?: ?string, hour?: ?string, party_size?: ?int, notes?: ?string, locale?: ?string}  $data
     */
    public function send(Company $company, array $data): bool
    {
        $this->rejection = null;
        $this->result = null;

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
                    'external_id' => 'webnu-'.(filled($data['form_id'] ?? null) ? $data['form_id'] : Str::uuid()),
                ], fn ($value) => $value !== null && $value !== ''));

            if ($response->successful()) {
                $status = $response->json('status');
                $paymentUrl = $response->json('payment_url');
                $this->result = [
                    'status' => in_array($status, ['confirmed', 'awaiting_payment'], true) ? $status : 'pending',
                    'payment_url' => is_string($paymentUrl) && str_starts_with($paymentUrl, 'https://') ? $paymentUrl : null,
                ];

                if ($this->result['status'] === 'awaiting_payment' && $this->result['payment_url'] === null) {
                    $this->result['status'] = 'pending';
                }

                return true;
            }

            if ($response->status() === 422 && in_array($response->json('error'), ['party_too_large', 'too_soon', 'too_far'], true)) {
                $this->rejection = ['reason' => $response->json('error'), 'limits' => (array) $response->json('limits', [])];

                return false;
            }

            Log::warning('SHOOW rechazó la solicitud de mesa', ['company_id' => $company->id, 'status' => $response->status()]);
        } catch (\Throwable $e) {
            report($e);
        }

        return false;
    }
}
