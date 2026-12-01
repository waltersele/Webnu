<?php

namespace App\Services\CartaExpress;

use App\Services\MenuScan\GeminiMenuScanProvider;
use App\Services\PreAlta\PreAltaIngestService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * «Tu carta en 1 minuto»: el restaurante escribe su nombre, lo buscamos en Google Business
 * (DataForSEO) y montamos su carta como pre-alta para que la vea y la reclame.
 *
 * Fuentes, por orden: 1) carta de Google Business («services»), 2) PDF de la carta en su web
 * (Gemini), 3) ninguna → le pedimos una foto (registro + escaneo con IA, ya existente).
 */
class CartaExpressService
{
    public const MAX_PRODUCTS = 250;

    private const CACHE_MINUTES = 60 * 24;

    public function __construct(
        private DataForSeoBusinessClient $dataForSeo,
        private PreAltaIngestService $preAlta,
    ) {}

    public function available(): bool
    {
        return $this->dataForSeo->configured();
    }

    /**
     * Restaurantes que coinciden con el nombre (y la ciudad, si la hay).
     *
     * @return list<array{cid: string, name: string, address: string, city: string, rating: ?float, reviews: int, has_menu: bool, website: ?string, image: ?string}>
     */
    public function search(string $name, string $city = ''): array
    {
        $key = 'carta-express:search:' . md5(Str::lower(trim($name)) . '|' . Str::lower(trim($city)));

        $items = Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->dataForSeo->searchByName($name));

        $wantedCity = Str::lower(Str::ascii(trim($city)));
        $candidates = [];
        foreach ($items as $item) {
            $cid = (string) ($item['cid'] ?? '');
            if ($cid === '') {
                continue;
            }
            $itemCity = (string) ($item['address_info']['city'] ?? '');
            if ($wantedCity !== '' && ! Str::contains(Str::lower(Str::ascii($itemCity . ' ' . ($item['address'] ?? ''))), $wantedCity)) {
                continue;
            }
            if (($item['work_time']['work_hours']['current_status'] ?? null) === 'closed_forever') {
                continue;
            }

            Cache::put('carta-express:listing:' . $cid, $item, now()->addMinutes(self::CACHE_MINUTES));

            $candidates[] = [
                'cid' => $cid,
                'name' => (string) ($item['title'] ?? ''),
                'address' => (string) ($item['address'] ?? ''),
                'city' => $itemCity,
                'rating' => isset($item['rating']['value']) ? (float) $item['rating']['value'] : null,
                'reviews' => (int) ($item['rating']['votes_count'] ?? 0),
                'has_menu' => count($item['services'] ?? []) > 0,
                'website' => $item['url'] ?? null,
                'image' => $item['main_image'] ?? null,
            ];
        }

        return array_slice($candidates, 0, 8);
    }

    /**
     * Monta la carta del restaurante como pre-alta.
     *
     * @return array{status: 'ok', source: string, name: string, public_url: string, claim_url: string, products: int}|array{status: 'no_menu', name: string}
     */
    public function build(string $cid): array
    {
        $listing = Cache::get('carta-express:listing:' . $cid) ?? $this->dataForSeo->findByCid($cid);
        if (! is_array($listing)) {
            throw new \InvalidArgumentException('No encontramos ese restaurante.');
        }

        $name = trim((string) ($listing['title'] ?? 'Mi restaurante'));
        $source = 'google_business';
        $sections = $this->sectionsFromGoogleBusiness($listing['services'] ?? []);

        if ($sections === [] && ! empty($listing['url'])) {
            $source = 'website_pdf';
            $sections = $this->sectionsFromWebsite((string) $listing['url']);
        }

        if ($sections === []) {
            return ['status' => 'no_menu', 'name' => $name];
        }

        $created = $this->preAlta->ingest([
            'restaurant_name' => $name,
            'logo_url' => $listing['logo'] ?? null,
            'sections' => $sections,
            'source_meta' => [
                'source' => 'carta_express',
                'menu_source' => $source,
                'cid' => $cid,
                'place_id' => $listing['place_id'] ?? null,
                'website' => $listing['url'] ?? null,
                'address' => $listing['address'] ?? null,
                'rating' => $listing['rating']['value'] ?? null,
            ],
        ]);

        return [
            'status' => 'ok',
            'source' => $source,
            'name' => $name,
            'public_url' => $created['public_url'],
            'claim_url' => $created['claim_url'],
            'products' => array_sum(array_map(fn ($s) => count($s['products']), $sections)),
        ];
    }

    /**
     * Carta de Google Business: [{category, title, snippet, price: {current}}].
     *
     * @return list<array{name: string, products: list<array<string, string>>}>
     */
    public function sectionsFromGoogleBusiness(array $services): array
    {
        $bySection = [];
        $count = 0;
        foreach ($services as $service) {
            if (! is_array($service) || trim((string) ($service['title'] ?? '')) === '' || $count >= self::MAX_PRODUCTS) {
                continue;
            }
            $section = trim((string) ($service['category'] ?? '')) ?: 'Carta';
            $price = $service['price']['current'] ?? null;
            $bySection[$section][] = [
                'name' => trim((string) $service['title']),
                'description' => trim((string) ($service['snippet'] ?? '')),
                'price_unit' => is_numeric($price) ? number_format((float) $price, 2, ',', '') : '',
            ];
            $count++;
        }

        $sections = [];
        foreach ($bySection as $name => $products) {
            $sections[] = ['name' => $name, 'products' => $products];
        }

        return $sections;
    }

    /**
     * Busca un PDF de la carta en la web del restaurante (portada o una página «carta/menú»)
     * y lo estructura con Gemini. Sin navegador: solo HTML y PDF.
     *
     * @return list<array{name: string, products: list<array<string, mixed>>}>
     */
    public function sectionsFromWebsite(string $url): array
    {
        try {
            $pdf = $this->findMenuPdf($url);
            if ($pdf === null) {
                return [];
            }

            if (! $this->isPublicUrl($pdf)) {
                return [];
            }

            $download = Http::timeout(20)->withOptions(['stream' => false])->get($pdf);
            if (! $download->successful() || strlen($download->body()) > 15 * 1024 * 1024
                || ! str_contains(strtolower((string) $download->header('Content-Type')), 'pdf')) {
                return [];
            }

            $path = tempnam(sys_get_temp_dir(), 'carta') . '.pdf';
            file_put_contents($path, $download->body());

            try {
                $result = app(GeminiMenuScanProvider::class)->scan([$path]);
            } finally {
                @unlink($path);
            }

            return $result->isSuccess() ? $result->sections : [];
        } catch (\Throwable $e) {
            Log::info('carta-express: no se pudo leer la carta de la web', ['url' => $url, 'error' => $e->getMessage()]);

            return [];
        }
    }

    private function findMenuPdf(string $url): ?string
    {
        $pages = [$url];
        $visited = 0;
        while ($pages !== [] && $visited < 2) {
            $page = array_shift($pages);
            $visited++;
            if (! $this->isPublicUrl($page)) {
                continue;
            }
            $html = Http::timeout(10)->get($page);
            if (! $html->successful()) {
                continue;
            }
            $links = $this->menuLinks($html->body(), $page);
            foreach ($links as $link) {
                if (preg_match('/\.pdf(\?|$)/i', $link)) {
                    return $link;
                }
            }
            foreach ($links as $link) {
                $pages[] = $link;
            }
        }

        return null;
    }

    /** Enlaces cuyo destino o texto menciona la carta o el menú, absolutos. @return list<string> */
    private function menuLinks(string $html, string $base): array
    {
        preg_match_all('/<a\s[^>]*href=["\']([^"\'#]+)["\'][^>]*>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER);
        $links = [];
        foreach ($m as [, $href, $text]) {
            $haystack = Str::lower(Str::ascii($href . ' ' . strip_tags($text)));
            if (! preg_match('/\b(carta|menu|menus|la-carta|nuestra-carta)\b|\.pdf/', $haystack)) {
                continue;
            }
            $links[] = $this->absolute($href, $base);
        }

        return array_values(array_unique(array_filter($links)));
    }

    /** Solo http(s) hacia IPs públicas: las URLs vienen de webs de terceros (evita SSRF). */
    public function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host']) || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }
        $ips = gethostbynamel($parts['host']) ?: [];
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    private function absolute(string $href, string $base): ?string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        if (str_starts_with($href, '//')) {
            return 'https:' . $href;
        }
        $parts = parse_url($base);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $root = $parts['scheme'] . '://' . $parts['host'];

        return str_starts_with($href, '/') ? $root . $href : rtrim($root . ($parts['path'] ?? '/'), '/') . '/' . $href;
    }
}
