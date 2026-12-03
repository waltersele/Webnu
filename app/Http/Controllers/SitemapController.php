<?php

namespace App\Http\Controllers;

use App\BlogPostTranslation;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $lastmod = Carbon::now()->toAtomString();

        $urls = [
            ['loc' => $baseUrl . '/', 'priority' => '1.0', 'changefreq' => 'weekly', 'lastmod' => $lastmod],
        ];
        foreach (\App\Support\LandingLocale::prefixed() as $homeLocale) {
            $urls[] = ['loc' => $baseUrl . '/' . $homeLocale, 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $lastmod];
        }
        $urls = [...$urls,
            ['loc' => $baseUrl . '/register', 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $lastmod],
            ['loc' => $baseUrl . '/legal/privacidad', 'priority' => '0.5', 'changefreq' => 'yearly', 'lastmod' => $lastmod],
            ['loc' => $baseUrl . '/legal/terminos', 'priority' => '0.5', 'changefreq' => 'yearly', 'lastmod' => $lastmod],
        ];

        $urls[] = ['loc' => $baseUrl . '/carta-alergenos', 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $lastmod];
        foreach (\App\Http\Controllers\AiAssistantController::LOCALE_PATHS as $aiPath) {
            $urls[] = ['loc' => $baseUrl . $aiPath, 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $lastmod];
        }

        foreach (array_keys(config('seo_landings', [])) as $seoSlug) {
            $urls[] = ['loc' => $baseUrl . '/' . $seoSlug, 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $lastmod];
        }

        foreach (array_keys(config('blog.locales', [])) as $locale) {
            $urls[] = [
                'loc' => route('blog.index', ['locale' => $locale]),
                'changefreq' => 'daily',
                'priority' => '0.8',
            ];
        }

        BlogPostTranslation::query()
            ->whereHas('post', fn ($q) => $q->published())
            ->orderBy('locale')
            ->orderBy('slug')
            ->chunk(200, function ($translations) use (&$urls) {
                foreach ($translations as $translation) {
                    $urls[] = [
                        'loc' => $translation->publicUrl(),
                        'changefreq' => 'monthly',
                        'priority' => '0.7',
                        'lastmod' => optional($translation->updated_at)->toAtomString(),
                    ];
                }
            });

        // No usar view('sitemap.xml'): en Blade el punto es separador de carpetas.
        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
