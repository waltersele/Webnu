<?php

namespace App\Services\CartaExpress;

use App\Services\MenuScan\GeminiMenuScanProvider;
use App\Services\PreAlta\PreAltaIngestService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * «Tu carta en 1 minuto»: el restaurante escribe su nombre, Gemini lo busca en Google y
 * montamos su carta como pre-alta para que la vea y la reclame.
 *
 * La carta sale solo del contenido real de su web, por este orden: 1) PDF de la carta,
 * 2) página de la carta en texto (con precios), 3) fotos de la carta. Si no hay nada, se le
 * pide una foto (registro y escaneo con IA, ya existente). Nunca de lo que «sepa» el modelo.
 */
class CartaExpressService
{
    private const CACHE_MINUTES = 60 * 24;

    private const MAX_PAGES = 3;

    private const MAX_IMAGES = 4;

    public function __construct(
        private GeminiPlaceSearch $search,
        private PreAltaIngestService $preAlta,
        private PublicUrlGuard $urls,
    ) {}

    public function available(): bool
    {
        return $this->search->configured();
    }

    /**
     * @return array{results: list<array{id: string, name: string, address: string, city: string, website: ?string, website_host: ?string, image: ?string, maps_url: string}>, attribution_html: ?string}
     */
    public function search(string $name, string $city = ''): array
    {
        $key = 'carta-express:search:' . md5(Str::lower(trim($name)) . '|' . Str::lower(trim($city)));
        $found = Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->search->search($name, $city));

        $results = [];
        foreach ($found['results'] as $place) {
            $id = substr(sha1(Str::lower($place['name'] . '|' . $place['address'] . '|' . ($place['website'] ?? ''))), 0, 20);
            Cache::put('carta-express:place:' . $id, $place, now()->addMinutes(self::CACHE_MINUTES));
            $results[] = $place + [
                'id' => $id,
                'website_host' => $place['website'] ? parse_url($place['website'], PHP_URL_HOST) : null,
                'image' => $place['website'] ? $this->previewImage((string) $place['website']) : null,
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($place['name'] . ' ' . $place['address'])),
            ];
        }

        return ['results' => $results, 'attribution_html' => $found['attribution_html'] ?? null];
    }

    /**
     * @return array{status: 'ok', source: string, menu_url: ?string, name: string, public_url: string, claim_url: string, products: int}|array{status: 'no_menu', name: string}
     */
    public function build(string $id): array
    {
        $place = Cache::get('carta-express:place:' . $id);
        if (! is_array($place)) {
            throw new \InvalidArgumentException('La búsqueda ha caducado. Busca tu restaurante otra vez.');
        }

        $name = trim((string) ($place['name'] ?? '')) ?: 'Mi restaurante';
        [$source, $sections, $menuUrl] = ! empty($place['website']) ? $this->menuFromWebsite((string) $place['website']) : [null, [], null];

        if ($sections === []) {
            return ['status' => 'no_menu', 'name' => $name];
        }

        $created = $this->preAlta->ingest([
            'restaurant_name' => $name,
            'sections' => $sections,
            'source_meta' => [
                'source' => 'carta_express',
                'menu_source' => $source,
                'menu_url' => $menuUrl,
                'website' => $place['website'] ?? null,
                'address' => $place['address'] ?? null,
                'found_with' => 'gemini_google_search',
            ],
        ]);

        return [
            'status' => 'ok',
            'source' => $source,
            'menu_url' => $menuUrl,
            'name' => $name,
            'public_url' => $created['public_url'],
            'claim_url' => $created['claim_url'],
            'products' => array_sum(array_map(fn ($s) => count($s['products'] ?? []), $sections)),
        ];
    }

    /**
     * Recorre la portada y hasta dos páginas de «carta/menú» y saca la carta.
     *
     * @return array{0: ?string, 1: list<array<string, mixed>>, 2: ?string} fuente, secciones y URL de la que sale la carta
     */
    public function menuFromWebsite(string $url): array
    {
        try {
            $pages = $this->fetchPages($url);
            if ($pages === []) {
                return [null, [], null];
            }

            // 1) PDF de la carta.
            foreach ($pages as $page) {
                foreach ($page['links'] as $link) {
                    if (preg_match('/\.pdf(\?|#|$)/i', $link) && ($sections = $this->sectionsFromPdf($link)) !== []) {
                        return ['website_pdf', $sections, $link];
                    }
                }
            }

            // 2) Página de la carta en texto, si tiene precios. Primero las de «carta/menú».
            foreach (array_reverse($pages) as $page) {
                if ($this->looksLikeMenuText($page['text'])) {
                    $result = app(GeminiMenuScanProvider::class)->scanText($page['text']);
                    if ($result->isSuccess()) {
                        return ['website_html', $result->sections, $page['url']];
                    }
                }
            }

            // 3) Fotos de la carta.
            $images = [];
            foreach ($pages as $page) {
                $images = array_merge($images, $page['menu_images']);
            }
            $images = array_slice(array_values(array_unique($images)), 0, self::MAX_IMAGES);
            $sections = $this->sectionsFromImages($images);
            if ($sections !== []) {
                return ['website_images', $sections, $images[0] ?? $url];
            }
        } catch (\Throwable $e) {
            Log::info('carta-express: no se pudo leer la carta de la web', ['url' => $url, 'error' => $e->getMessage()]);
        }

        return [null, [], null];
    }

    /**
     * Foto del local para la ficha de resultados: la imagen que su propia web declara para
     * compartir (og:image o twitter:image). Solo https y de direcciones públicas.
     */
    private function previewImage(string $website): ?string
    {
        return Cache::remember('carta-express:image:' . md5($website), now()->addMinutes(self::CACHE_MINUTES), function () use ($website) {
            try {
                [$response, $finalUrl] = $this->get($website, 5);
                if ($response === null || ! $response->successful()) {
                    return null;
                }
                $html = mb_substr($response->body(), 0, 300_000);
                foreach (['og:image', 'og:image:url', 'twitter:image'] as $property) {
                    if (preg_match('/<meta[^>]+(?:property|name)=["\']' . preg_quote($property, '/') . '["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $m)
                        || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\']' . preg_quote($property, '/') . '["\']/i', $html, $m)) {
                        $image = $this->absolute($m[1], $finalUrl);
                        if ($image && str_starts_with(strtolower($image), 'https://')) {
                            return $image;
                        }
                    }
                }
            } catch (\Throwable) {
                // Sin foto: la ficha usa la inicial del nombre.
            }

            return null;
        });
    }

    /** @return list<array{url: string, text: string, links: list<string>, menu_images: list<string>}> */
    private function fetchPages(string $url): array
    {
        $queue = [$url];
        $seen = [];
        $pages = [];
        while ($queue !== [] && count($pages) < self::MAX_PAGES) {
            $current = array_shift($queue);
            if (isset($seen[$current]) || ! $this->urls->allows($current)) {
                continue;
            }
            $seen[$current] = true;

            [$response, $current] = $this->get($current, 12);
            if ($response === null || ! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
                continue;
            }
            $html = mb_substr($response->body(), 0, 2_000_000);
            $links = $this->menuLinks($html, $current);
            $pages[] = [
                'url' => $current,
                'text' => $this->htmlToText($html),
                'links' => $links,
                'menu_images' => $this->menuImages($html, $current),
            ];
            foreach ($links as $link) {
                if (! preg_match('/\.(pdf|jpe?g|png|webp)(\?|#|$)/i', $link)) {
                    $queue[] = $link;
                }
            }
        }

        return $pages;
    }

    /**
     * GET que sigue las redirecciones a mano y comprueba cada salto: una web pública no
     * puede mandarnos a una dirección interna (SSRF).
     *
     * @return array{0: ?\Illuminate\Http\Client\Response, 1: string}
     */
    private function get(string $url, int $timeout): array
    {
        for ($hop = 0; $hop <= 3; $hop++) {
            if (! $this->urls->allows($url)) {
                return [null, $url];
            }
            $response = Http::timeout($timeout)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; WebnuBot/1.0; +https://webnu.es)'])
                ->get($url);
            if (! $response->redirect()) {
                return [$response, $url];
            }
            $next = $this->absolute((string) $response->header('Location'), $url);
            if ($next === null) {
                return [null, $url];
            }
            $url = $next;
        }

        return [null, $url];
    }

    private function sectionsFromPdf(string $url): array
    {
        $path = $this->download($url, 'pdf', 15 * 1024 * 1024);
        if ($path === null) {
            return [];
        }
        try {
            $result = app(GeminiMenuScanProvider::class)->scan([$path]);
        } finally {
            @unlink($path);
        }

        return $result->isSuccess() ? $result->sections : [];
    }

    /** @param list<string> $urls */
    private function sectionsFromImages(array $urls): array
    {
        $paths = array_values(array_filter(array_map(fn ($u) => $this->download($u, 'image/', 8 * 1024 * 1024), $urls)));
        if ($paths === []) {
            return [];
        }
        try {
            $result = app(GeminiMenuScanProvider::class)->scan($paths);
        } finally {
            foreach ($paths as $path) {
                @unlink($path);
            }
        }

        return $result->isSuccess() ? $result->sections : [];
    }

    /** Descarga a un archivo temporal si el tipo y el tamaño encajan. */
    private function download(string $url, string $type, int $maxBytes): ?string
    {
        [$response] = $this->get($url, 20);
        if ($response === null) {
            return null;
        }
        $contentType = strtolower((string) $response->header('Content-Type'));
        if (! $response->successful() || ! str_contains($contentType, $type) || strlen($response->body()) > $maxBytes) {
            return null;
        }
        $extension = match (true) {
            str_contains($contentType, 'pdf') => 'pdf',
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            default => 'jpg',
        };
        $path = tempnam(sys_get_temp_dir(), 'carta') . '.' . $extension;
        file_put_contents($path, $response->body());

        return $path;
    }

    private function looksLikeMenuText(string $text): bool
    {
        // Varios precios en euros: «12,50 €», «12.50€», «€ 9».
        return mb_strlen($text) >= 200
            && preg_match_all('/(\d{1,3}[.,]\d{2}\s?€|€\s?\d{1,3}([.,]\d{2})?|\d{1,3}\s?€)/u', $text) >= 4;
    }

    private function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg|nav|footer|header)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
        $html = preg_replace('#<(br|/p|/div|/li|/tr|/h[1-6])\b[^>]*>#i', "\n", $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text) ?? '';
        $text = preg_replace("/\n\s*\n+/", "\n", $text) ?? '';

        return trim($text);
    }

    /** Enlaces cuyo destino o texto mencionan la carta o el menú, absolutos y del mismo sitio. @return list<string> */
    private function menuLinks(string $html, string $base): array
    {
        preg_match_all('/<a\s[^>]*href=["\']([^"\'#]+)["\'][^>]*>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER);
        $baseHost = parse_url($base, PHP_URL_HOST);
        $links = [];
        foreach ($m as [, $href, $text]) {
            $haystack = Str::lower(Str::ascii($href . ' ' . strip_tags($text)));
            if (! preg_match('/\b(carta|cartas|menu|menus|la-carta|nuestra-carta|food|drinks)\b|\.pdf/', $haystack)) {
                continue;
            }
            $absolute = $this->absolute($href, $base);
            $host = $absolute ? parse_url($absolute, PHP_URL_HOST) : null;
            // Los PDF pueden estar en otro dominio (CDN); las páginas, solo del mismo sitio.
            if ($absolute && ($host === $baseHost || preg_match('/\.pdf(\?|#|$)/i', $absolute))) {
                $links[] = $absolute;
            }
        }

        return array_values(array_unique($links));
    }

    /** Imágenes cuyo archivo o texto alternativo mencionan la carta. @return list<string> */
    private function menuImages(string $html, string $base): array
    {
        preg_match_all('/<img\s[^>]*>/is', $html, $m);
        $images = [];
        foreach ($m[0] as $tag) {
            if (! preg_match('/\bsrc=["\']([^"\']+)["\']/i', $tag, $src)) {
                continue;
            }
            preg_match('/\balt=["\']([^"\']*)["\']/i', $tag, $alt);
            $haystack = Str::lower(Str::ascii($src[1] . ' ' . ($alt[1] ?? '')));
            if (preg_match('/\b(carta|menu)\b/', $haystack) && ($absolute = $this->absolute($src[1], $base))) {
                $images[] = $absolute;
            }
        }

        return array_values(array_unique($images));
    }

    private function absolute(string $href, string $base): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        if (str_starts_with($href, '//')) {
            return 'https:' . $href;
        }
        if (preg_match('#^(mailto|tel|javascript|data):#i', $href)) {
            return null;
        }
        $parts = parse_url($base);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $root = $parts['scheme'] . '://' . $parts['host'];
        if (str_starts_with($href, '/')) {
            return $root . $href;
        }
        $dir = rtrim(preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/') ?? '/', '/');

        return $root . $dir . '/' . $href;
    }
}
