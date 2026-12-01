<?php

namespace App\Http\Controllers\Admin;

use App\Company;
use App\Http\Controllers\Concerns\SendsTcpdfResponse;
use App\Http\Controllers\Controller;
use App\Services\AllergenMenu\AllergenMenuService;
use App\Services\MenuService;
use App\Services\UserPlanService;
use TCPDF;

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

        $html = $this->buildMenuHtml($company, $sections, $plans->shouldShowWebnuBadge(auth()->user()));
        $pdf = $this->newPdf('Carta ' . $company->name);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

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
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="alergenos-' . preg_replace('/[^a-z0-9\-]+/i', '-', $company->slug) . '.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    protected function buildMenuHtml(Company $company, $sections, bool $webnuBrand = true): string
    {
        $logoHtml = '';
        $logoPath = $this->imagePathForTcpdf($company->logo);
        if ($logoPath !== '') {
            $logoHtml = '<p style="text-align:center;"><img src="@' . $logoPath . '" height="48"></p>';
        }

        $html = $logoHtml
            . '<h1 style="text-align:center;font-size:22px;margin-bottom:4px;">' . e($company->name) . '</h1>'
            . '<p style="text-align:center;font-size:10px;color:#666;margin-bottom:16px;">'
            . e($company->publicUrl())
            . '</p>';

        foreach ($sections as $section) {
            $products = $section->products->filter(function ($product) {
                return (bool) $product->enabled;
            });

            if ($products->isEmpty()) {
                continue;
            }

            $html .= '<h2 style="font-size:14px;border-bottom:1px solid #ddd;padding-bottom:4px;margin:14px 0 8px;">'
                . e($section->name) . '</h2>';

            foreach ($products as $product) {
                $price = $this->formatProductPrice($product);
                $desc = trim((string) $product->description);
                if (strlen($desc) > 180) {
                    $desc = substr($desc, 0, 177) . '…';
                }

                $html .= '<table cellpadding="2" cellspacing="0" style="width:100%;margin-bottom:6px;">'
                    . '<tr>'
                    . '<td style="width:72%;vertical-align:top;">'
                    . '<strong style="font-size:11px;">' . e($product->name) . '</strong>';

                if ($desc !== '') {
                    $html .= '<br><span style="font-size:9px;color:#555;">' . e($desc) . '</span>';
                }

                $html .= $this->allergensHtml($product);

                $html .= '</td>'
                    . '<td style="width:28%;text-align:right;vertical-align:top;font-size:11px;white-space:nowrap;">'
                    . ($price !== '' ? e($price) : '')
                    . '</td>'
                    . '</tr></table>';
            }
        }

        $publishedCount = 0;
        foreach ($sections as $section) {
            $publishedCount += $section->products->filter(function ($product) {
                return (bool) $product->enabled;
            })->count();
        }

        if ($publishedCount === 0) {
            $html .= '<p style="text-align:center;color:#666;margin-top:24px;">Aún no hay platos publicados en tu carta.</p>';
        }

        $html .= '<p style="text-align:center;font-size:8px;color:#999;margin-top:20px;">'
            . ($webnuBrand ? 'Generado con Webnu.es · ' : '') . e(now()->format('d/m/Y')) . '</p>';

        return $html;
    }

    /** Iconos y nombres de los alérgenos del plato, para la carta impresa. */
    protected function allergensHtml($product): string
    {
        $allergens = $product->relationLoaded('allergens') ? $product->allergens : $product->allergens()->get();
        if ($allergens->isEmpty()) {
            return '';
        }

        $parts = [];
        foreach ($allergens as $allergen) {
            $icon = $this->imagePathForTcpdf('alergenos/' . \App\Services\AllergenCatalogService::slugFromAllergen($allergen) . '.png');
            $parts[] = ($icon !== '' ? '<img src="' . $icon . '" width="9" height="9"> ' : '') . e($allergen->name);
        }

        return '<br><span style="font-size:8px;color:#475569;">Alérgenos: ' . implode(' &nbsp; ', $parts) . '</span>';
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

    protected function newPdf(string $title): TCPDF
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name', 'Webnu'));
        $pdf->SetAuthor(config('app.name', 'Webnu'));
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->SetFont('helvetica', '', 10);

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
