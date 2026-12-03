<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * La web pública usa Tailwind compilado (scripts/build-landing-css.sh),
 * no el CDN de desarrollo cdn.tailwindcss.com.
 */
class LandingTailwindCssTest extends TestCase
{
    use RefreshDatabase;

    public function test_ninguna_vista_usa_el_cdn_de_tailwind(): void
    {
        $offenders = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($f) => str_contains($f->getContents(), 'cdn.tailwindcss.com'))
            ->map(fn ($f) => $f->getRelativePathname())
            ->values()->all();

        $this->assertSame([], $offenders);
    }

    public function test_el_css_compilado_existe_e_incluye_las_clases_de_marca(): void
    {
        $css = File::get(public_path('css/landing-tailwind.css'));

        foreach (['.bg-primary', '.text-headline-xl', '.max-w-container-max', '.px-margin-mobile', '.font-headline'] as $class) {
            $this->assertStringContainsString($class, $css, $class);
        }
    }

    public function test_las_paginas_publicas_cargan_el_css_compilado(): void
    {
        foreach (['/', '/register', '/es/blog', '/legal/privacidad'] as $path) {
            $html = $this->withHeader('Accept-Language', 'es-ES')->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('css/landing-tailwind.css', $html, $path);
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $html, $path);
        }
    }

    public function test_toda_vista_con_la_cabecera_publica_incluye_el_css(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $src = $file->getContents();
            if (str_contains($src, "@include('landing.partials.head')")) {
                $this->assertStringContainsString("@include('landing.partials.tailwind-css')", $src, $file->getRelativePathname());
            }
        }
    }
}
