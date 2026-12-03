<?php

namespace App\Console\Commands;

use App\Company;
use App\Services\LogoColorAnalyzer;
use App\Services\LogoTrimmer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Recorta el margen liso de los logos ya subidos. Antes de tocar cada uno guarda
 * una copia del original en img/negocios/originales/. No borra nada.
 */
class TrimLogos extends Command
{
    protected $signature = 'webnu:trim-logos
                            {--company= : Solo esta empresa (id)}
                            {--dry-run : Lista los logos que se recortarían sin escribir}';

    protected $description = 'Quita el margen liso de los logos (guarda copia del original) para que se vean grandes en la carta.';

    public function handle(LogoTrimmer $trimmer, LogoColorAnalyzer $analyzer): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $query = Company::query()->whereNotNull('logo')->where('logo', '!=', '');
        if ($this->option('company')) {
            $query->whereKey((int) $this->option('company'));
        }

        $trimmed = 0;
        $query->orderBy('id')->chunkById(50, function ($companies) use ($trimmer, $analyzer, $dryRun, &$trimmed) {
            foreach ($companies as $company) {
                $path = public_path('img/' . $company->logo);
                $box = is_file($path) ? $trimmer->contentBox($path) : null;
                if ($box === null) {
                    continue;
                }

                [, , , , $w, $h] = $box;
                [$ow, $oh] = getimagesize($path);
                $this->line(sprintf('#%d %s: %dx%d → %dx%d', $company->id, $company->name, $ow, $oh, $w, $h));
                $trimmed++;

                if ($dryRun) {
                    continue;
                }

                $original = 'negocios/originales/' . basename($company->logo);
                if (! Storage::exists($original) && ! Storage::copy($company->logo, $original)) {
                    $this->warn("  No se pudo copiar el original; se omite #{$company->id}.");
                    continue;
                }

                if ($trimmer->trim($path)) {
                    $analysis = $analyzer->analyze($path);
                    $company->logo_luminance = $analysis['luminance'];
                    $company->logo_has_solid_bg = $analysis['has_solid_bg'];
                    $company->logo_dominant_hex = $analysis['dominant_hex'];
                    $company->logo_chip_variant = $analysis['chip_variant'];
                    $company->save();
                }
            }
        });

        $this->info(($dryRun ? '[dry-run] ' : '') . "Logos con margen recortable: {$trimmed}.");

        return self::SUCCESS;
    }
}
