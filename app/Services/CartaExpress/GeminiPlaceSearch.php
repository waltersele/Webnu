<?php

namespace App\Services\CartaExpress;

use App\PlatformSetting;
use App\Services\Ai\AiUsage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Busca un bar o restaurante en Google con Gemini (Grounding with Google Search) y
 * devuelve las coincidencias con su web oficial. Solo localiza el negocio: la carta se
 * saca después del contenido real de su web, nunca de lo que diga el modelo.
 */
class GeminiPlaceSearch
{
    /** Webs que no son la del local: directorios, redes y reservas. */
    private const NOT_OFFICIAL = [
        'tripadvisor.', 'thefork.', 'eltenedor.', 'instagram.com', 'facebook.com', 'tiktok.com', 'x.com', 'twitter.com',
        'google.', 'goo.gl', 'yelp.', 'just-eat.', 'justeat.', 'glovoapp.', 'ubereats.', 'deliveroo.', 'restaurantguru.',
        'paginasamarillas.', 'cylex.', 'tuugo.', 'wikipedia.', 'linktr.ee',
    ];

    public function configured(): bool
    {
        return trim((string) PlatformSetting::geminiApiKey()) !== '';
    }

    /**
     * @return array{results: list<array{name: string, address: string, city: string, website: ?string}>, attribution_html: ?string}
     */
    public function search(string $name, string $city = ''): array
    {
        $apiKey = trim((string) PlatformSetting::geminiApiKey());
        if ($apiKey === '') {
            throw new \RuntimeException('Gemini no está configurado en Ajustes.');
        }

        $body = null;
        $baseUrl = rtrim((string) config('menu_scan.gemini.base_url'), '/');
        foreach (PlatformSetting::geminiModelsToTry(PlatformSetting::geminiModel()) as $model) {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->timeout(40)
                ->acceptJson()
                ->post($baseUrl . '/models/' . $model . ':generateContent', [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $this->prompt($name, $city)]]]],
                    'tools' => [['google_search' => (object) []]],
                    'generationConfig' => ['temperature' => 0.1],
                ]);

            if ($response->successful()) {
                $body = $response->json();
                app(AiUsage::class)->record(is_array($body) ? $body : null, $model, true);
                break;
            }

            // Modelo sin búsqueda o no disponible: se prueba el siguiente.
            if (in_array($response->status(), [400, 403, 404], true)) {
                Log::info('carta-express: modelo Gemini sin búsqueda, se prueba otro', [
                    'model' => $model,
                    'status' => $response->status(),
                    'error' => mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 300),
                ]);

                continue;
            }

            throw new \RuntimeException('Gemini respondió ' . $response->status() . ': ' . mb_substr((string) ($response->json('error.message') ?? ''), 0, 300));
        }

        if (! is_array($body)) {
            throw new \RuntimeException('Ningún modelo de Gemini pudo hacer la búsqueda.');
        }

        $text = collect($body['candidates'][0]['content']['parts'] ?? [])->pluck('text')->filter()->implode("\n");

        return [
            'results' => $this->parseResults($text),
            'attribution_html' => $body['candidates'][0]['groundingMetadata']['searchEntryPoint']['renderedContent'] ?? null,
        ];
    }

    private function prompt(string $name, string $city): string
    {
        $where = trim($city) !== '' ? ' en ' . trim($city) . ' (España)' : ' en España';

        return <<<PROMPT
Busca en Google el bar, restaurante o cafetería llamado «{$name}»{$where}.
Devuelve SOLO un JSON válido, sin texto alrededor, con esta forma:
{"results":[{"name":"","address":"","city":"","website":""}]}
Reglas:
- Hasta 5 negocios de hostelería reales que coincidan; el más probable primero.
- "website": la web oficial del propio local, empezando por http. Nunca TripAdvisor, TheFork, Google Maps, Instagram, Facebook, plataformas de reparto ni directorios. Vacío si no tiene web propia.
- No inventes nada: si no estás seguro de un dato, déjalo vacío. Si no encuentras el local, devuelve {"results":[]}.
PROMPT;
    }

    /** @return list<array{name: string, address: string, city: string, website: ?string}> */
    private function parseResults(string $text): array
    {
        $json = json_decode($text, true);
        if (! is_array($json) && preg_match('/\{[\s\S]*"results"[\s\S]*\}/', $text, $m)) {
            $json = json_decode($m[0], true);
        }

        $results = [];
        foreach ((array) ($json['results'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $results[] = [
                'name' => mb_substr($name, 0, 120),
                'address' => mb_substr(trim((string) ($row['address'] ?? '')), 0, 200),
                'city' => mb_substr(trim((string) ($row['city'] ?? '')), 0, 80),
                'website' => $this->officialWebsite((string) ($row['website'] ?? '')),
            ];
            if (count($results) >= 5) {
                break;
            }
        }

        return $results;
    }

    private function officialWebsite(string $url): ?string
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (self::NOT_OFFICIAL as $needle) {
            if (str_contains($host, $needle)) {
                return null;
            }
        }

        return $url;
    }
}
