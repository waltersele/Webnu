<?php

namespace App\Services\CartaExpress;

use Colorful\Saas\Contracts\PlatformSettings;
use Illuminate\Support\Facades\Http;

/**
 * Búsqueda de negocios en Google Business (Google Maps) con la API de DataForSEO.
 * Credenciales en Ajustes → DataForSEO (dataforseo.login / dataforseo.password).
 */
class DataForSeoBusinessClient
{
    private const ENDPOINT = 'https://api.dataforseo.com/v3/business_data/business_listings/search/live';

    /** Centro de la península con radio que cubre España, Baleares y Canarias; luego se filtra ES. */
    private const SPAIN_AREA = '38.5,-6.5,2000';

    public function __construct(private PlatformSettings $settings) {}

    public function configured(): bool
    {
        return $this->login() !== '' && $this->password() !== '';
    }

    /** @return list<array<string, mixed>> */
    public function searchByName(string $name, int $limit = 20): array
    {
        return $this->query([
            'title' => mb_substr($name, 0, 200),
            'location_coordinate' => self::SPAIN_AREA,
            'filters' => [['address_info.country_code', '=', 'ES']],
            'limit' => $limit,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findByCid(string $cid): ?array
    {
        return $this->query([
            'location_coordinate' => self::SPAIN_AREA,
            'filters' => [['cid', '=', $cid]],
            'limit' => 1,
        ])[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private function query(array $task): array
    {
        if (! $this->configured()) {
            throw new \RuntimeException('DataForSEO no está configurado en Ajustes.');
        }

        $response = Http::withBasicAuth($this->login(), $this->password())
            ->timeout(25)
            ->acceptJson()
            ->post(self::ENDPOINT, [$task]);

        if (! $response->successful()) {
            throw new \RuntimeException('DataForSEO respondió ' . $response->status());
        }

        $items = $response->json('tasks.0.result.0.items');

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    private function login(): string
    {
        return trim((string) $this->settings->get('dataforseo.login', ''));
    }

    private function password(): string
    {
        return trim((string) $this->settings->get('dataforseo.password', ''));
    }
}
