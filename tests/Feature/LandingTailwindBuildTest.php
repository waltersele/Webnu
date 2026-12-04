<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * El Tailwind de la web pública está compilado (public/css/landing-tailwind.css).
 * Si una vista usa una clase con variante (md:, lg:, hover:…) que no está en el CSS
 * compilado, en producción no hace nada: así desapareció el menú de la portada.
 * Arreglo: scripts/build-landing-css.sh y subir el CSS.
 */
class LandingTailwindBuildTest extends TestCase
{
    public function test_las_clases_con_variante_de_las_vistas_publicas_estan_compiladas(): void
    {
        $css = file_get_contents(public_path('css/landing-tailwind.css'));
        $views = array_merge(
            [resource_path('views/landing-preview.blade.php')],
            glob(resource_path('views/landing/partials/*.blade.php')),
            glob(resource_path('views/{carta-express,carta-alergenos,asistente-ia,seo}/*.blade.php'), GLOB_BRACE),
        );

        $missing = [];
        foreach ($views as $view) {
            preg_match_all('/\bclass="([^"]*)"/', file_get_contents($view), $matches);
            foreach ($matches[1] as $classes) {
                foreach (preg_split('/\s+/', $classes) as $class) {
                    if (! preg_match('/^(sm|md|lg|xl|2xl|hover|focus|disabled):[a-z0-9\-\/\[\]\.#%]+$/', $class)) {
                        continue;
                    }
                    // Selector exacto: «.lg\:flex» no vale si solo existe «.lg\:flex-row».
                    $selector = '/\.'.preg_quote(addcslashes($class, ':/[].#%'), '/').'(?![\w\-\\\\])/';
                    if (! preg_match($selector, $css)) {
                        $missing[$class] = basename($view);
                    }
                }
            }
        }

        $this->assertSame([], $missing, 'Clases sin compilar (ejecuta scripts/build-landing-css.sh): '.json_encode($missing));
    }
}
