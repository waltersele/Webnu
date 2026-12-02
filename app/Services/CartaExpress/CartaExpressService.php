<?php

namespace App\Services\CartaExpress;

use App\Services\Ai\AiUsage;
use App\Services\MenuScan\GeminiMenuScanProvider;
use App\Services\MenuScan\MenuScanResult;
use App\Services\PreAlta\PreAltaIngestService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * «Tu carta en 1 minuto»: el restaurante escribe su nombre, Gemini lo busca en Google y
 * montamos su carta como pre-alta para que la vea y la reclame.
 *
 * La carta sale solo del contenido real de su web (en español si la web tiene varios idiomas),
 * por este orden: 1) PDF de la carta, 2) páginas de carta y menús en texto (con precios),
 * 3) fotos de la carta. La IA separa la carta (platos con precio propio) de los menús de precio
 * cerrado (del día, degustación, grupos), y cada cosa se importa en su sitio. Si no hay nada,
 * se le pide una foto (registro y escaneo con IA, ya existente). Nunca de lo que «sepa» el modelo.
 */
class CartaExpressService
{
    private const CACHE_MINUTES = 60 * 24;

    private const MAX_PAGES = 5;

    private const MAX_PDFS = 2;

    /** Códigos de idioma que no son español (rutas /en/, ?lang=fr, carta-en.pdf…). */
    private const FOREIGN_LANGS = 'en|eng|english|fr|de|it|pt|nl|ru|zh|ja|ko|ar|ca|eu|gl|sv|da|no|fi|pl';

    private const MAX_IMAGES = 4;

    public function __construct(
        private GeminiPlaceSearch $search,
        private PreAltaIngestService $preAlta,
        private PublicUrlGuard $urls,
        private AiUsage $usage,
    ) {}

    /** Tope de gasto diario alcanzado: no se hacen más llamadas a la IA hasta mañana. */
    private function ensureBudget(): void
    {
        if ($this->usage->publicBudgetReached()) {
            throw new BudgetReachedException('Hoy se han montado muchas cartas y hemos llegado al límite diario. Vuelve mañana o regístrate gratis y sube tu carta desde tu panel.');
        }
    }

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
        $found = Cache::get($key);
        if (! is_array($found)) {
            $this->ensureBudget();
            $found = $this->usage->as('carta_express_search', fn () => $this->search->search($name, $city));
            Cache::put($key, $found, now()->addMinutes(self::CACHE_MINUTES));
        }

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
        if (! empty($place['website'])) {
            $this->ensureBudget();
        }
        [$source, $sections, $menuUrl, $menus, $externalMenu] = ! empty($place['website'])
            ? $this->usage->as('carta_express_web', fn () => $this->menuFromWebsite((string) $place['website']))
            : [null, [], null, [], null];

        if ($sections === [] && $menus === []) {
            return ['status' => 'no_menu', 'name' => $name, 'external_menu_url' => $externalMenu];
        }

        return $this->createPreAlta($name, $place, $source, $sections, $menus, $menuUrl, $externalMenu);
    }

    /**
     * Carta a partir de las fotos o el PDF que sube el propio restaurante (o hace con el móvil).
     *
     * @param  list<string>  $paths  archivos temporales (se borran al terminar)
     * @return array<string, mixed>
     */
    public function fromUpload(string $name, ?string $placeId, array $paths): array
    {
        $this->ensureBudget();
        $place = $placeId ? Cache::get('carta-express:place:' . $placeId) : null;
        $place = is_array($place) ? $place : [];
        $name = trim($name) ?: (trim((string) ($place['name'] ?? '')) ?: 'Mi restaurante');

        $isPdf = $paths !== [] && mime_content_type($paths[0]) === 'application/pdf';
        try {
            $result = $this->usage->as('carta_express_photo', fn () => app(GeminiMenuScanProvider::class)->scan($paths));
        } finally {
            foreach ($paths as $path) {
                @unlink($path);
            }
        }

        if (! $result->hasContent()) {
            return ['status' => 'unreadable', 'name' => $name];
        }

        return $this->createPreAlta($name, $place, $isPdf ? 'upload_pdf' : 'upload_photo', $result->sections, $result->menus, null, null);
    }

    /** @return array<string, mixed> */
    private function createPreAlta(string $name, array $place, ?string $source, array $sections, array $menus, ?string $menuUrl, ?string $externalMenu): array
    {
        $created = $this->preAlta->ingest([
            'restaurant_name' => $name,
            'sections' => $sections,
            'menus' => $menus,
            'source_meta' => [
                'source' => 'carta_express',
                'menu_source' => $source,
                'menu_url' => $menuUrl,
                'external_menu_url' => $externalMenu,
                'website' => $place['website'] ?? null,
                'address' => $place['address'] ?? null,
                'found_with' => $place !== [] ? 'gemini_google_search' : null,
            ],
        ]);

        return [
            'status' => 'ok',
            'source' => $source,
            'menu_url' => $menuUrl,
            'name' => $name,
            'public_url' => $created['public_url'],
            'claim_url' => $created['claim_url'],
            'products' => MenuScanResult::countItems($sections, $menus),
            'menus' => count($menus),
            'carta_found' => $sections !== [],
            'external_menu_url' => $sections === [] ? $externalMenu : null,
        ];
    }

    /**
     * Recorre la portada y hasta cuatro páginas de «carta/menú» y saca la carta y los menús.
     * La carta sale de la primera fuente que la tenga; los menús, igual (pueden venir de otra:
     * p. ej. la carta en PDF y los menús de grupo en una página).
     *
     * @return array{0: ?string, 1: list<array<string, mixed>>, 2: ?string, 3: list<array<string, mixed>>, 4: ?string} fuente, secciones, URL de la que sale, menús y carta en una app externa
     */
    public function menuFromWebsite(string $url): array
    {
        $found = ['sections' => [], 'menus' => [], 'source' => null, 'url' => null, 'external' => null];
        $take = function (MenuScanResult $result, string $source, string $from, bool $addMenus = false) use (&$found): void {
            if (! $result->hasContent()) {
                return;
            }
            // Varios PDF de menús (grupos, Navidad…): se suman, sin repetir nombres.
            if ($addMenus && $found['menus'] !== [] && $result->menus !== []) {
                $names = array_map(fn ($m) => mb_strtolower($m['name']), $found['menus']);
                foreach ($result->menus as $menu) {
                    if (! in_array(mb_strtolower($menu['name']), $names, true)) {
                        $found['menus'][] = $menu;
                    }
                }
            }
            if ($found['sections'] === [] && $result->sections !== []) {
                $found['sections'] = $result->sections;
                $found['source'] = $source;
                $found['url'] = $from;
            }
            if ($found['menus'] === [] && $result->menus !== []) {
                $found['menus'] = $result->menus;
                $found['source'] ??= $source;
                $found['url'] ??= $from;
            }
        };
        $complete = fn () => $found['sections'] !== [] && $found['menus'] !== [];

        try {
            $pages = $this->fetchPages($url);
            if ($pages === []) {
                return [null, [], null, [], null];
            }

            $found['external'] = $this->externalMenuLink($pages);

            // 1) PDF de la carta (y de los menús, si tienen otro).
            $pdfs = [];
            foreach ($pages as $page) {
                foreach ($page['links'] as $link) {
                    if (preg_match('/\.pdf(\?|#|$)/i', $link)) {
                        $pdfs[] = $link;
                    }
                }
            }
            foreach (array_slice(array_values(array_unique($pdfs)), 0, self::MAX_PDFS) as $pdf) {
                if ($found['sections'] !== [] && $found['menus'] !== [] && ! $this->looksLikeMenusFile($pdf)) {
                    break;
                }
                $take($this->scanPdf($pdf), 'website_pdf', $pdf, true);
            }

            // 2) Páginas con precios, juntas en una sola lectura. Primero las de «carta/menú».
            if (! $complete()) {
                $menuPages = array_values(array_filter(array_reverse($pages), fn ($page) => $this->looksLikeMenuText($page['text'])));
                if ($menuPages !== []) {
                    $text = implode("\n\n", array_map(fn ($page) => "=== Página: {$page['url']} ===\n{$page['text']}", $menuPages));
                    $take(app(GeminiMenuScanProvider::class)->scanText($text), 'website_html', $menuPages[0]['url']);
                }
            }

            // 3) Fotos de la carta, si aún no hay carta.
            if ($found['sections'] === []) {
                $images = [];
                foreach ($pages as $page) {
                    $images = array_merge($images, $page['menu_images']);
                }
                $images = array_slice(array_values(array_unique($images)), 0, self::MAX_IMAGES);
                if ($images !== []) {
                    $take($this->scanImages($images), 'website_images', $images[0]);
                }
            }
        } catch (\Throwable $e) {
            Log::info('carta-express: no se pudo leer la carta de la web', ['url' => $url, 'error' => $e->getMessage()]);
        }

        return [$found['source'], $found['sections'], $found['url'], $found['menus'], $found['external']];
    }

    private function looksLikeMenusFile(string $url): bool
    {
        return (bool) preg_match('/men[uú]s?[-_ ]?(grupo|navidad|degustaci|eventos|empresa)|grupos|navidad/i', rawurldecode($url));
    }

    /**
     * Carta en una app externa (otra web a la que enlaza el botón «Ver carta»). Sin navegador no
     * podemos leerla, pero se lo decimos al restaurante.
     *
     * @param list<array<string, mixed>> $pages
     */
    private function externalMenuLink(array $pages): ?string
    {
        foreach ($pages as $page) {
            foreach ($page['external'] ?? [] as $link) {
                return $link;
            }
        }

        return null;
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
        $fallback = null; // portada en otro idioma, por si su versión en español no carga
        $addPage = function (string $html, string $pageUrl) use (&$pages, &$queue): void {
            $links = $this->menuLinks($html, $pageUrl);
            $pages[] = [
                'url' => $pageUrl,
                'text' => $this->htmlToText($html),
                'links' => $links,
                'menu_images' => $this->menuImages($html, $pageUrl),
                'external' => $this->externalMenuLinks($html, $pageUrl),
            ];
            foreach ($links as $link) {
                if (! preg_match('/\.(pdf|jpe?g|png|webp)(\?|#|$)/i', $link)) {
                    $queue[] = $link;
                }
            }
        };

        while (($queue !== [] || $fallback !== null) && count($pages) < self::MAX_PAGES) {
            if ($queue === []) {
                $addPage(...$fallback);
                $fallback = null;

                continue;
            }
            $current = array_shift($queue);
            if (isset($seen[$current]) || ! $this->urls->allows($current)) {
                continue;
            }
            $seen[$current] = true;

            [$response, $current] = $this->get($current, 12);
            $seen[$current] = true;
            if ($response === null || ! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
                continue;
            }
            $html = mb_substr($response->body(), 0, 2_000_000);

            // Portada en otro idioma (p. ej. en inglés): si enlaza su versión en español, vamos a esa.
            if ($pages === [] && $fallback === null && ! $this->isSpanishPage($html, $current)
                && ($spanish = $this->spanishVersion($html, $current)) && ! isset($seen[$spanish])) {
                $fallback = [$html, $current];
                $queue = [$spanish];

                continue;
            }
            $fallback = null;
            $addPage($html, $current);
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
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; WebnuBot/1.0; +https://webnu.es)',
                    'Accept-Language' => 'es-ES,es;q=0.9',
                ])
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

    private function scanPdf(string $url): MenuScanResult
    {
        $path = $this->download($url, 'pdf', 15 * 1024 * 1024);
        if ($path === null) {
            return MenuScanResult::failed('No se pudo descargar el PDF.');
        }
        try {
            $result = app(GeminiMenuScanProvider::class)->scan([$path]);
        } finally {
            @unlink($path);
        }

        return $result;
    }

    /** @param list<string> $urls */
    private function scanImages(array $urls): MenuScanResult
    {
        $paths = array_values(array_filter(array_map(fn ($u) => $this->download($u, 'image/', 8 * 1024 * 1024), $urls)));
        if ($paths === []) {
            return MenuScanResult::failed('No se pudieron descargar las fotos.');
        }
        try {
            $result = app(GeminiMenuScanProvider::class)->scan($paths);
        } finally {
            foreach ($paths as $path) {
                @unlink($path);
            }
        }

        return $result;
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
        preg_match_all('/<a\s([^>]*)href=["\']([^"\'#]+)["\']([^>]*)>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER);
        $baseHost = parse_url($base, PHP_URL_HOST);
        $links = [];
        foreach ($m as [, $before, $href, $after, $text]) {
            $haystack = Str::lower(Str::ascii($href . ' ' . strip_tags($text)));
            if (! preg_match('/\b(carta|cartas|menu|menus|la-carta|nuestra-carta|food|drinks)\b|\.pdf/', $haystack)) {
                continue;
            }
            if (preg_match('/hreflang=["\']?([a-z]{2})/i', $before . $after, $lang) && strtolower($lang[1]) !== 'es') {
                continue;
            }
            $absolute = $this->absolute($href, $base);
            if ($absolute === null || $this->isForeignLanguageUrl($absolute)) {
                continue;
            }
            $host = $absolute ? parse_url($absolute, PHP_URL_HOST) : null;
            // Los PDF pueden estar en otro dominio (CDN); las páginas, solo del mismo sitio.
            if ($absolute && ($host === $baseHost || preg_match('/\.pdf(\?|#|$)/i', $absolute))) {
                $links[] = $absolute;
            }
        }

        return array_values(array_unique($links));
    }

    /** Enlaces «Ver carta» a otra web (apps de cartas digitales), sin redes sociales ni directorios. @return list<string> */
    private function externalMenuLinks(string $html, string $base): array
    {
        preg_match_all('/<a\s([^>]*)href=["\'](https?:\/\/[^"\'#]+)[^"\']*["\']([^>]*)>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER);
        $baseHost = preg_replace('/^www\./', '', (string) parse_url($base, PHP_URL_HOST));
        $links = [];
        foreach ($m as [, $before, $href, $after, $text]) {
            $haystack = Str::lower(Str::ascii($before . ' ' . $after . ' ' . strip_tags($text)));
            $host = preg_replace('/^www\./', '', (string) parse_url($href, PHP_URL_HOST));
            if ($host === '' || $host === $baseHost || preg_match('/\.pdf(\?|$)/i', $href)
                || preg_match('/(facebook|instagram|twitter|x\.com|tiktok|youtube|google|goo\.gl|tripadvisor|thefork|eltenedor|glovo|ubereats|just-eat|justeat|deliveroo|booking|covermanager|wa\.me|whatsapp)/i', $host)) {
                continue;
            }
            if (preg_match('/\b(ver carta|nuestra carta|la carta|carta digital|ver menu|carta)\b/', $haystack)) {
                $links[] = $href;
            }
        }

        return array_values(array_unique($links));
    }

    /** Rutas de otra versión de idioma: /en/…, ?lang=fr, carta-en.pdf, menu_english.pdf. */
    private function isForeignLanguageUrl(string $url): bool
    {
        $path = Str::lower(rawurldecode((string) parse_url($url, PHP_URL_PATH)));
        $query = Str::lower((string) parse_url($url, PHP_URL_QUERY));
        $langs = self::FOREIGN_LANGS;

        return (bool) (preg_match('#^/(' . $langs . ')([-_][a-z]{2})?(/|$)#', $path)
            || preg_match('#(^|&)(lang|language|locale|hl|wpml_lang)=(' . $langs . ')\b#', $query)
            || preg_match('#[-_.](en|eng|fr|fra|ger|ita)[-_.][^/]*\.pdf$|[-_.](en|eng|fr|fra|ger|ita)\.pdf$#', $path)
            || preg_match('#(english|ingles|anglais|englisch|deutsch|francais|italiano)#', $path));
    }

    private function isSpanishPage(string $html, string $url): bool
    {
        if (preg_match('/<html[^>]*\blang=["\']?([a-z]{2})/i', $html, $m)) {
            return strtolower($m[1]) === 'es';
        }

        return ! $this->isForeignLanguageUrl($url);
    }

    /** Enlace a la versión en español: <link rel="alternate" hreflang="es"> o el selector de idioma. */
    private function spanishVersion(string $html, string $base): ?string
    {
        preg_match_all('/<(?:link|a)\s[^>]*>/is', $html, $tags);
        foreach ($tags[0] as $tag) {
            if (preg_match('/hreflang=["\']?es([-_][a-z]{2})?["\'\s>]/i', $tag) && preg_match('/href=["\']([^"\'#]+)["\']/i', $tag, $href)) {
                $absolute = $this->absolute($href[1], $base);
                if ($absolute && parse_url($absolute, PHP_URL_HOST) === parse_url($base, PHP_URL_HOST)) {
                    return $absolute;
                }
            }
        }
        // Sin hreflang: la ruta /es/ del mismo sitio si la portada estaba en /en/.
        $path = (string) parse_url($base, PHP_URL_PATH);
        if (preg_match('#^/(' . self::FOREIGN_LANGS . ')(/|$)#i', $path)) {
            $root = parse_url($base, PHP_URL_SCHEME) . '://' . parse_url($base, PHP_URL_HOST);

            return $root . '/es/';
        }

        return null;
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
