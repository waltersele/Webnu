<?php

namespace App\Services\AllergenMenu;

use App\MenuPreRegistration;
use App\Services\PreAlta\PreAltaIngestService;
use TCPDF;

/**
 * Generador gratuito de carta de alérgenos (/carta-alergenos).
 *
 * El hostelero escribe sus platos y marca sus alérgenos. Se guarda como pre-alta (para que
 * pueda quedársela como carta digital) y se genera la tabla en PDF con un QR a la versión online.
 */
class AllergenMenuService
{
    public const MAX_DISHES = 150;

    public function __construct(private PreAltaIngestService $preAlta) {}

    /** @return array<string, array{name: string, color: string}> slug => datos, en el orden oficial */
    public static function catalog(): array
    {
        return config('allergens.catalog', []);
    }

    /**
     * @param  list<array{name: string, section?: ?string, allergens?: list<string>}>  $dishes  alérgenos por slug
     * @return array{id: int, public_url: string, claim_url: string}
     */
    public function create(string $restaurantName, array $dishes): array
    {
        $catalog = self::catalog();
        $bySection = [];
        foreach (array_slice($dishes, 0, self::MAX_DISHES) as $dish) {
            $name = trim((string) ($dish['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $section = trim((string) ($dish['section'] ?? '')) ?: 'Carta';
            $allergens = [];
            foreach ((array) ($dish['allergens'] ?? []) as $slug) {
                if (isset($catalog[$slug])) {
                    $allergens[] = $catalog[$slug]['name'];
                }
            }
            $bySection[$section][] = ['name' => $name, 'allergens' => array_values(array_unique($allergens))];
        }

        if ($bySection === []) {
            throw new \InvalidArgumentException('Añade al menos un plato.');
        }

        $sections = [];
        foreach ($bySection as $name => $products) {
            $sections[] = ['name' => $name, 'products' => $products];
        }

        $created = $this->preAlta->ingest([
            'restaurant_name' => trim($restaurantName) ?: 'Mi restaurante',
            'sections' => $sections,
            'source_meta' => ['source' => 'carta_alergenos'],
        ]);

        return ['id' => (int) $created['id'], 'public_url' => $created['public_url'], 'claim_url' => $created['claim_url']];
    }

    /** PDF de una carta creada con el generador público (siempre con la marca Webnu). */
    public function pdf(MenuPreRegistration $registration): string
    {
        return $this->table(
            (string) $registration->restaurant_name,
            (array) ($registration->menu_json['sections'] ?? []),
            url('/pre-alta/' . $registration->public_slug),
            true,
        );
    }

    /**
     * Tabla de alérgenos en A4 apaisado: platos en filas, los 14 alérgenos en columnas.
     *
     * @param  iterable<array{name?: string, products?: iterable<array{name?: string, allergens?: list<string>}>}>  $sections  alérgenos por nombre del catálogo
     */
    public function table(string $restaurantName, iterable $sections, string $qrUrl, bool $webnuBrand = true): string
    {
        $catalog = self::catalog();
        $nameToSlug = [];
        foreach ($catalog as $slug => $item) {
            $nameToSlug[mb_strtolower($item['name'])] = $slug;
        }

        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Webnu');
        $pdf->SetAuthor('Webnu');
        $pdf->SetTitle('Carta de alérgenos - ' . $restaurantName);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->AddPage();

        $html = '<h1 style="font-size:18pt;color:#0f172a;">' . e($restaurantName) . '</h1>'
            . '<p style="font-size:10pt;color:#475569;">Información sobre alérgenos (Reglamento UE 1169/2011). '
            . 'Si tienes alguna alergia o intolerancia, consulta a nuestro personal.</p>';

        $iconW = 15.2;
        $header = '<tr><th width="64mm" style="background-color:#f1f5f9;"><b>Plato</b></th>';
        foreach ($catalog as $slug => $item) {
            $icon = $this->iconPath($slug);
            $header .= '<th width="' . $iconW . 'mm" align="center" style="background-color:#f1f5f9;font-size:6pt;">'
                . ($icon ? '<img src="' . $icon . '" width="20" height="20"><br>' : '')
                . e($item['name']) . '</th>';
        }
        $header .= '</tr>';

        $rows = '';
        foreach ($sections as $section) {
            $rows .= '<tr><td colspan="' . (count($catalog) + 1) . '" style="background-color:#e6f1fb;"><b>' . e($section['name'] ?? '') . '</b></td></tr>';
            foreach ((array) ($section['products'] ?? []) as $product) {
                $has = [];
                foreach ((array) ($product['allergens'] ?? []) as $name) {
                    if (isset($nameToSlug[mb_strtolower((string) $name)])) {
                        $has[$nameToSlug[mb_strtolower((string) $name)]] = true;
                    }
                }
                $rows .= '<tr nobr="true"><td width="64mm">' . e($product['name'] ?? '') . '</td>';
                foreach ($catalog as $slug => $item) {
                    $rows .= '<td width="' . $iconW . 'mm" align="center" style="font-size:11pt;color:' . $item['color'] . ';">'
                        . (isset($has[$slug]) ? '●' : '') . '</td>';
                }
                $rows .= '</tr>';
            }
        }

        $html .= '<table border="0.3" cellpadding="3" style="border-color:#cbd5e1;"><thead>' . $header . '</thead>' . $rows . '</table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        // QR a la versión online, bajo la tabla (nueva página si no cabe).
        if ($pdf->GetY() + 30 > $pdf->getPageHeight() - 16) {
            $pdf->AddPage();
        }
        $y = $pdf->GetY() + 2;
        $pdf->write2DBarcode($qrUrl, 'QRCODE,M', 10, $y, 26, 26);
        $pdf->SetXY(40, $y + 4);
        $pdf->SetFont('dejavusans', '', 8.5);
        $pdf->SetTextColor(71, 85, 105);
        $note = "● Contiene el alérgeno.\nEscanea el código QR para ver esta carta en el móvil.";
        if ($webnuBrand) {
            $note .= "\nCarta de alérgenos creada gratis con webnu.es";
        }
        $pdf->MultiCell(240, 0, $note, 0, 'L');

        return $pdf->Output('carta-alergenos.pdf', 'S');
    }

    private function iconPath(string $slug): ?string
    {
        $path = public_path('img/alergenos/' . $slug . '.png');

        return is_file($path) ? str_replace('\\', '/', realpath($path) ?: $path) : null;
    }
}
