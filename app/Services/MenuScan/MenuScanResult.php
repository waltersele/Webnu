<?php

namespace App\Services\MenuScan;

class MenuScanResult
{
    /** @var string */
    public $provider;

    /** @var bool */
    public $fallbackUsed = false;

    /** @var array<int, array{name: string, products: array<int, array<string, mixed>>}> */
    public $sections = [];

    /**
     * Menús de precio cerrado (menú del día, degustación, grupos…): su precio es del menú,
     * no de cada plato.
     *
     * @var array<int, array{name: string, price: string, subtitle: ?string, includes: ?string, sections: array<int, array{name: string, items: array<int, string>}>}>
     */
    public $menus = [];

    /** @var string|null */
    public $errorMessage;

    /** @var string|null Códigos: quota_exceeded, auth_error, etc. */
    public $errorCode;

    /** @var array<int, string> */
    public $warnings = [];

    public static function fromSections(array $sections, string $provider, bool $fallbackUsed = false, array $menus = []): self
    {
        $result = new self();
        $result->sections = self::normalizeSections($sections);
        $result->menus = self::normalizeMenus($menus);
        $result->provider = $provider;
        $result->fallbackUsed = $fallbackUsed;

        return $result;
    }

    public static function failed(string $message, string $provider = 'none', ?string $errorCode = null): self
    {
        $result = new self();
        $result->provider = $provider;
        $result->errorMessage = $message;
        $result->errorCode = $errorCode;
        $result->sections = [];

        return $result;
    }

    public function isQuotaExceeded(): bool
    {
        return $this->errorCode === 'quota_exceeded';
    }

    public function isTransientFailure(): bool
    {
        return in_array($this->errorCode, ['server_error', 'quota_exceeded'], true);
    }

    public function isSuccess(): bool
    {
        return $this->errorMessage === null && count($this->sections) > 0;
    }

    /** Hay carta o menús (para quien sabe importar ambos, como «Tu carta en 1 minuto»). */
    public function hasContent(): bool
    {
        return $this->errorMessage === null && (count($this->sections) > 0 || count($this->menus) > 0);
    }

    public function toParsedMenu(): array
    {
        return ['sections' => $this->sections];
    }

    /**
     * @param mixed $sections
     * @return array<int, array{name: string, products: array<int, array<string, mixed>>}>
     */
    public static function normalizeSections($sections): array
    {
        if (! is_array($sections)) {
            return [];
        }

        $normalized = [];
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }
            $name = trim((string) ($section['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $products = [];
            foreach ($section['products'] ?? [] as $product) {
                if (! is_array($product)) {
                    continue;
                }
                $productName = trim((string) ($product['name'] ?? ''));
                if ($productName === '') {
                    continue;
                }
                $priceUnit = self::normalizePrice($product['price_unit'] ?? $product['price'] ?? '');
                $pricePortion = isset($product['price_portion']) && $product['price_portion'] !== ''
                    ? self::normalizePrice($product['price_portion'])
                    : null;
                $rawAllergens = $product['allergens'] ?? [];
                if (is_string($rawAllergens)) {
                    $rawAllergens = preg_split('/\s*,\s*/', $rawAllergens) ?: [];
                }
                $allergens = [];
                foreach ($rawAllergens as $allergenName) {
                    $allergenName = trim((string) $allergenName);
                    if ($allergenName !== '') {
                        $allergens[] = $allergenName;
                    }
                }

                $products[] = [
                    'name' => $productName,
                    'description' => trim((string) ($product['description'] ?? '')) ?: null,
                    'price_unit' => $priceUnit,
                    'price_portion' => $pricePortion,
                    'allergens' => array_values(array_unique($allergens)),
                ];
            }
            if (count($products) > 0) {
                $normalized[] = [
                    'name' => $name,
                    'products' => $products,
                ];
            }
        }

        return $normalized;
    }

    /**
     * @param mixed $menus
     * @return array<int, array{name: string, price: string, subtitle: ?string, includes: ?string, sections: array<int, array{name: string, items: array<int, string>}>}>
     */
    public static function normalizeMenus($menus): array
    {
        if (! is_array($menus)) {
            return [];
        }

        $normalized = [];
        foreach ($menus as $menu) {
            if (! is_array($menu)) {
                continue;
            }
            $name = trim((string) ($menu['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $sections = [];
            foreach ($menu['sections'] ?? [] as $section) {
                if (! is_array($section)) {
                    continue;
                }
                $items = [];
                foreach ($section['items'] ?? [] as $item) {
                    $label = trim((string) (is_array($item) ? ($item['name'] ?? $item['label'] ?? '') : $item));
                    if ($label !== '') {
                        $items[] = mb_substr($label, 0, 255);
                    }
                }
                if ($items !== []) {
                    $sections[] = [
                        'name' => mb_substr(trim((string) ($section['name'] ?? '')) ?: 'Platos', 0, 255),
                        'items' => $items,
                    ];
                }
            }
            if ($sections === []) {
                continue;
            }
            $normalized[] = [
                'name' => mb_substr($name, 0, 255),
                'price' => self::normalizePrice($menu['price'] ?? ''),
                'subtitle' => mb_substr(trim((string) ($menu['subtitle'] ?? '')), 0, 140) ?: null,
                'includes' => mb_substr(trim((string) ($menu['includes'] ?? '')), 0, 200) ?: null,
                'sections' => $sections,
            ];
        }

        return $normalized;
    }

    /** Número de platos: los de la carta y los de cada menú. */
    public static function countItems(array $sections, array $menus = []): int
    {
        $count = array_sum(array_map(fn ($s) => count($s['products'] ?? []), $sections));
        foreach ($menus as $menu) {
            $count += array_sum(array_map(fn ($s) => count($s['items'] ?? []), $menu['sections'] ?? []));
        }

        return $count;
    }

    /** «50,00» → 50.00 (para columnas decimales). */
    public static function priceToDecimal(string $price): ?float
    {
        $price = self::normalizePrice($price);
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $price)) {
            $price = str_replace('.', '', $price);
        }
        $price = str_replace(',', '.', $price);

        return is_numeric($price) && (float) $price >= 0 ? round((float) $price, 2) : null;
    }

    public static function normalizePrice($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $value = str_replace(['€', 'EUR', 'eur'], '', $value);
        $value = trim($value);
        $value = preg_replace('/\s+/', '', $value) ?? $value;
        if (preg_match('/^\d+,\d{2}$/', $value)) {
            return $value;
        }
        if (preg_match('/^\d+\.\d{2}$/', $value)) {
            return str_replace('.', ',', $value);
        }
        if (preg_match('/^\d+$/', $value)) {
            return $value . ',00';
        }

        return $value;
    }
}
