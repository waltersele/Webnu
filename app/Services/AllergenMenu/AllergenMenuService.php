<?php

namespace App\Services\AllergenMenu;

use App\MenuPreRegistration;
use App\Services\PreAlta\PreAltaIngestService;
use App\Support\Pdf\WebnuPdf;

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
     * @param  array{color?: ?string, logo?: ?string}  $style  color de la marca (#rrggbb) y ruta local del logo
     */
    public function table(string $restaurantName, iterable $sections, string $qrUrl, bool $webnuBrand = true, array $style = []): string
    {
        $catalog = self::catalog();
        $nameToSlug = [];
        foreach ($catalog as $slug => $item) {
            $nameToSlug[mb_strtolower($item['name'])] = $slug;
        }

        $color = WebnuPdf::hex($style['color'] ?? null, '#1e3a8a');
        $ink = WebnuPdf::readable($color);
        [$r, $g, $b] = WebnuPdf::rgb($color);
        $onBand = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255 > 0.62 ? [15, 23, 42] : [255, 255, 255];

        $pdf = new WebnuPdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Webnu');
        $pdf->SetAuthor('Webnu');
        $pdf->SetTitle('Carta de alérgenos - ' . $restaurantName);
        $pdf->setPrintHeader(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 20);
        $footer = 'Escanea el código QR para ver la carta en el móvil · Información actualizada el ' . now()->format('d/m/Y');
        if ($webnuBrand) {
            $footer .= ' · Creada gratis con webnu.es';
        }
        $pdf->setWebnuFooter($qrUrl, $footer);
        $pdf->AddPage();

        // Banda de cabecera con el color de la marca.
        $pdf->SetFillColor($r, $g, $b);
        $pdf->Rect(0, 0, $pdf->getPageWidth(), 30, 'F');
        $textX = 10;
        $logo = $style['logo'] ?? null;
        if ($logo && is_file($logo)) {
            $pdf->SetFillColor(255, 255, 255);
            $pdf->RoundedRect(10, 5, 20, 20, 3, '1111', 'F');
            $pdf->Image($logo, 11.5, 6.5, 17, 17, '', '', '', true, 300, '', false, false, 0, 'CM');
            $textX = 35;
        }
        $pdf->SetTextColor(...$onBand);
        $pdf->SetFont('dejavusans', 'B', 20);
        $pdf->SetXY($textX, 6.5);
        $pdf->Cell(200, 10, $restaurantName, 0, 1, 'L', false, '', 1);
        $pdf->SetFont('dejavusans', '', 9.5);
        $pdf->SetX($textX);
        $pdf->Cell(200, 6, 'Carta de alérgenos · Reglamento (UE) 1169/2011', 0, 1, 'L');
        $pdf->SetFont('dejavusans', 'B', 8.5);
        $pdf->SetXY(200, 9);
        $pdf->MultiCell(87, 0, "¿Alergias o intolerancias?\nConsulta a nuestro personal antes de pedir.", 0, 'R');
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetY(35);
        $pdf->SetFont('dejavusans', '', 9);

        $iconW = 15.2;
        $headBg = WebnuPdf::tint($color, 0.08);
        $header = '<tr><th width="64mm" style="background-color:' . $headBg . ';font-size:9pt;color:' . $ink . ';"><b>PLATO</b></th>';
        foreach ($catalog as $slug => $item) {
            $icon = $this->iconPath($slug);
            $header .= '<th width="' . $iconW . 'mm" align="center" style="background-color:' . $headBg . ';font-size:6pt;color:#334155;">'
                . ($icon ? '<img src="' . $icon . '" width="22" height="22"><br>' : '')
                . e($item['name']) . '</th>';
        }
        $header .= '</tr>';

        $rows = '';
        $sectionBg = WebnuPdf::tint($color, 0.16);
        foreach ($sections as $section) {
            $rows .= '<tr nobr="true"><td colspan="' . (count($catalog) + 1) . '" style="background-color:' . $sectionBg . ';color:' . $ink . ';font-size:9.5pt;"><b>'
                . e(mb_strtoupper((string) ($section['name'] ?? ''))) . '</b></td></tr>';
            $i = 0;
            foreach ((array) ($section['products'] ?? []) as $product) {
                $has = [];
                foreach ((array) ($product['allergens'] ?? []) as $name) {
                    if (isset($nameToSlug[mb_strtolower((string) $name)])) {
                        $has[$nameToSlug[mb_strtolower((string) $name)]] = true;
                    }
                }
                $bg = $i++ % 2 ? '#f8fafc' : '#ffffff';
                $rows .= '<tr nobr="true"><td width="64mm" style="background-color:' . $bg . ';font-size:9pt;">' . e($product['name'] ?? '') . '</td>';
                foreach ($catalog as $slug => $item) {
                    $icon = isset($has[$slug]) ? $this->iconPath($slug) : null;
                    $rows .= '<td width="' . $iconW . 'mm" align="center" style="background-color:' . $bg . ';">'
                        . ($icon ? '<img src="' . $icon . '" width="13" height="13">' : '') . '</td>';
                }
                $rows .= '</tr>';
            }
        }

        // Bordes finos en gris claro (TCPDF ignora border-color en <table>; sí lo respeta en cada celda).
        $cellBorder = 'border:0.2px solid #d5dde8;';
        $header = str_replace(['<th width', 'style="'], ['<th width', 'style="' . $cellBorder], $header);
        $rows = str_replace('style="', 'style="' . $cellBorder, $rows);
        $html = '<table cellpadding="3.5"><thead>' . $header . '</thead>' . $rows . '</table>';
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->removeTrailingEmptyPage(10);

        // QR grande al final, para escanear desde la pared o la barra (el pie lleva uno pequeño).
        if ($pdf->GetY() + 32 <= $pdf->getPageHeight() - 22) {
            $y = $pdf->GetY() + 4;
            $pdf->SetFillColor(...WebnuPdf::rgb(WebnuPdf::tint($color, 0.08)));
            $pdf->RoundedRect(10, $y, 120, 30, 3, '1111', 'F');
            $pdf->write2DBarcode($qrUrl, 'QRCODE,M', 13, $y + 3, 24, 24);
            $pdf->SetXY(41, $y + 7);
            $pdf->SetFont('dejavusans', 'B', 11);
            $pdf->SetTextColor(...WebnuPdf::rgb($ink));
            $pdf->Cell(85, 6, 'Mira la carta en tu móvil', 0, 2, 'L');
            $pdf->SetFont('dejavusans', '', 8.5);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->MultiCell(85, 0, 'Escanea el código con la cámara para ver los platos y sus alérgenos.', 0, 'L');
        }

        return $pdf->Output('carta-alergenos.pdf', 'S');
    }

    private function iconPath(string $slug): ?string
    {
        $path = public_path('img/alergenos/' . $slug . '.png');

        return is_file($path) ? str_replace('\\', '/', realpath($path) ?: $path) : null;
    }
}
