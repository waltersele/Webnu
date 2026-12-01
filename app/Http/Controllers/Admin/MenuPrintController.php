<?php

namespace App\Http\Controllers\Admin;

use App\Company;
use App\Http\Controllers\Concerns\SendsTcpdfResponse;
use App\Http\Controllers\Controller;
use App\Services\AllergenMenu\AllergenMenuService;
use App\Services\MenuService;
use App\Services\UserPlanService;
use App\Services\AllergenCatalogService;
use App\Support\Pdf\WebnuPdf;

class MenuPrintController extends Controller
{
    use SendsTcpdfResponse;

    public function printPdf(Company $company, MenuService $menuService, UserPlanService $plans)
    {
        $this->authorize('view', $company);
        $plans->assertCanUsePdfMenu(auth()->user());

        if ((int) $company->menu_type === 2 && $company->menu_type_2_pdf) {
            $pdfPath = public_path('img/' . ltrim($company->menu_type_2_pdf, '/'));
            if (is_file($pdfPath)) {
                return response()->file($pdfPath, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="carta-' . $company->slug . '.pdf"',
                ]);
            }
        }

        $sections = $menuService->sectionsForCompany($company)
            ->filter(function ($section) {
                return (bool) $section->enabled;
            });

        $webnuBrand = $plans->shouldShowWebnuBadge(auth()->user());
        $html = $this->buildMenuHtml($company, $sections, $webnuBrand);
        $pdf = $this->newPdf('Carta ' . $company->name);
        $footer = 'Escanea el QR para ver la carta con fotos · ' . $company->publicUrl();
        if ($webnuBrand) {
            $footer .= ' · Hecha con webnu.es';
        }
        $pdf->setWebnuFooter($company->publicUrl(), $footer, $this->accentColor($company));
        $pdf->AddPage();
        $pdf->writeHTML($html, false, false, true, false, '');
        $pdf->removeTrailingEmptyPage($pdf->getMargins()['top']);

        $filename = 'carta-' . preg_replace('/[^a-z0-9\-]+/i', '-', $company->slug) . '.pdf';

        return $this->inlinePdfResponse($pdf, $filename);
    }

    /**
     * Tabla de alérgenos de la carta en PDF. Todos los planes: informar de los alérgenos es
     * obligatorio y el generador público ya la da gratis. Sin marca Webnu en los planes que la quitan.
     */
    public function allergensPdf(Company $company, MenuService $menuService, UserPlanService $plans, AllergenMenuService $allergenMenu)
    {
        $this->authorize('view', $company);

        $sections = [];
        foreach ($menuService->sectionsForCompany($company) as $section) {
            $products = [];
            foreach ($section->products as $product) {
                if (! $product->enabled) {
                    continue;
                }
                $products[] = [
                    'name' => (string) $product->name,
                    'allergens' => $product->allergens->pluck('name')->all(),
                ];
            }
            if ($products !== []) {
                $sections[] = ['name' => (string) $section->name, 'products' => $products];
            }
        }

        if ($sections === []) {
            return back()->withErrors(['allergens' => 'Añade platos a tu carta para descargar la tabla de alérgenos.']);
        }

        $binary = $allergenMenu->table(
            (string) $company->name,
            $sections,
            $company->publicUrl(),
            $plans->shouldShowWebnuBadge(auth()->user()),
            ['color' => $company->themeColor('primary'), 'logo' => $this->imagePathForTcpdf($company->logo) ?: null],
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="alergenos-' . preg_replace('/[^a-z0-9\-]+/i', '-', $company->slug) . '.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /** Color de la marca de la carta, legible sobre blanco. */
    protected function accentColor(Company $company): string
    {
        return WebnuPdf::readable(WebnuPdf::hex($company->themeColor('primary'), '#1e3a8a'));
    }

    protected function buildMenuHtml(Company $company, $sections, bool $webnuBrand = true): string
    {
        $accent = $this->accentColor($company);
        $soft = WebnuPdf::tint($accent, 0.35);

        // Cabecera: logo, nombre y datos de contacto.
        $html = '';
        $logoPath = $this->imagePathForTcpdf($company->logo);
        if ($logoPath !== '') {
            $html .= '<p style="text-align:center;"><img src="' . $logoPath . '" height="70"></p>';
        }
        $html .= '<h1 style="text-align:center;font-family:dejavuserif;font-size:26pt;color:#0f172a;">' . e($company->name) . '</h1>';

        $contact = array_filter([
            trim(implode(', ', array_filter([$company->address, $company->city]))),
            $company->phone ?: $company->mobile_phone,
        ]);
        if ($contact !== []) {
            $html .= '<p style="text-align:center;font-size:9pt;color:#64748b;">' . e(implode('  ·  ', $contact)) . '</p>';
        }
        $html .= $this->divider($accent, 40, 1.2);

        $usedAllergens = [];
        $publishedCount = 0;

        foreach ($sections as $section) {
            $products = $section->products->filter(fn ($product) => (bool) $product->enabled);
            if ($products->isEmpty()) {
                continue;
            }

            $html .= '<p></p><h2 style="text-align:center;font-size:13pt;letter-spacing:2px;color:' . $accent . ';">'
                . e(mb_strtoupper((string) $section->name)) . '</h2>'
                . $this->divider($soft, 18, 0.6);

            foreach ($products as $product) {
                $publishedCount++;
                $price = $this->formatProductPrice($product);
                $desc = trim((string) $product->description);
                if (mb_strlen($desc) > 220) {
                    $desc = mb_substr($desc, 0, 217) . '…';
                }

                $html .= '<table cellpadding="0" cellspacing="0" nobr="true" style="width:100%;">'
                    . '<tr><td style="width:78%;font-size:11pt;color:#0f172a;"><b>' . e($product->name) . '</b></td>'
                    . '<td style="width:22%;text-align:right;font-size:11pt;color:' . $accent . ';"><b>' . e($price) . '</b></td></tr>';
                if ($desc !== '') {
                    $html .= '<tr><td colspan="2" style="font-size:9pt;color:#64748b;"><i>' . e($desc) . '</i></td></tr>';
                }
                $allergens = $this->allergensHtml($product, $usedAllergens);
                if ($allergens !== '') {
                    $html .= '<tr><td colspan="2">' . $allergens . '</td></tr>';
                }
                $html .= '<tr><td colspan="2" style="font-size:5pt;line-height:1.6;border-bottom:0.2px solid #e2e8f0;"> </td></tr>'
                    . '<tr><td colspan="2" style="font-size:5pt;"> </td></tr></table>';
            }
        }

        if ($publishedCount === 0) {
            $html .= '<p style="text-align:center;color:#666;margin-top:24px;">Aún no hay platos publicados en tu carta.</p>';
        }

        // Leyenda con los alérgenos que aparecen en la carta.
        if ($usedAllergens !== []) {
            ksort($usedAllergens);
            $legend = [];
            foreach ($usedAllergens as $name => $icon) {
                $legend[] = ($icon !== '' ? '<img src="' . $icon . '" width="11" height="11"> ' : '') . e($name);
            }
            $html .= '<p></p><table cellpadding="6" nobr="true" style="width:100%;background-color:' . WebnuPdf::tint($accent, 0.07) . ';">'
                . '<tr><td style="font-size:8pt;color:#334155;"><b>Alérgenos</b> &nbsp; ' . implode(' &nbsp;&nbsp; ', $legend)
                . '<br><span style="color:#64748b;">Si tienes alguna alergia o intolerancia, consulta a nuestro personal.</span></td></tr></table>';
        }

        return $html;
    }

    /** Línea centrada de adorno. */
    protected function divider(string $color, int $widthMm, float $thickness): string
    {
        $side = (182 - $widthMm) / 2;

        return '<table cellpadding="0" cellspacing="0" style="width:100%;"><tr>'
            . '<td style="width:' . $side . 'mm;"></td>'
            . '<td style="width:' . $widthMm . 'mm;border-bottom:' . $thickness . 'px solid ' . $color . ';font-size:2pt;"> </td>'
            . '<td style="width:' . $side . 'mm;"></td></tr></table>';
    }

    /**
     * Iconos y nombres de los alérgenos del plato, para la carta impresa.
     *
     * @param  array<string, string>  $used  nombre => icono, acumula los alérgenos de la carta para la leyenda
     */
    protected function allergensHtml($product, array &$used = []): string
    {
        $allergens = $product->relationLoaded('allergens') ? $product->allergens : $product->allergens()->get();
        if ($allergens->isEmpty()) {
            return '';
        }

        $parts = [];
        foreach ($allergens as $allergen) {
            $icon = $this->imagePathForTcpdf('alergenos/' . AllergenCatalogService::slugFromAllergen($allergen) . '.png');
            $used[$allergen->name] = $icon;
            $parts[] = ($icon !== '' ? '<img src="' . $icon . '" width="10" height="10"> ' : '') . e($allergen->name);
        }

        return '<span style="font-size:7.5pt;color:#475569;">' . implode(' &nbsp; ', $parts) . '</span>';
    }

    protected function formatProductPrice($product): string
    {
        $parts = [];
        if ($product->price_unit) {
            $parts[] = $product->price_unit . ' €';
        }
        if ($product->price_portion) {
            $parts[] = $product->price_portion . ' € / ración';
        }

        return implode(' · ', $parts);
    }

    protected function newPdf(string $title): WebnuPdf
    {
        $pdf = new WebnuPdf('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name', 'Webnu'));
        $pdf->SetAuthor(config('app.name', 'Webnu'));
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->SetFont('dejavusans', '', 10);

        return $pdf;
    }

    protected function imagePathForTcpdf(?string $relative): string
    {
        if (!$relative) {
            return '';
        }

        $path = public_path('img/' . ltrim($relative, '/'));
        if (!is_file($path)) {
            return '';
        }

        $resolved = realpath($path) ?: $path;

        return str_replace('\\', '/', $resolved);
    }

}
