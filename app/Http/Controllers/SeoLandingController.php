<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Landings por búsqueda (config/seo_landings.php): una vista y el contenido en config.
 */
class SeoLandingController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $page = config('seo_landings.' . $slug);
        abort_unless(is_array($page), 404);


        return view('seo.landing', [
            'slug' => $slug,
            'page' => $page,
            'links' => $page['links'] ?? [],
            'pageTitle' => $page['title'],
            'metaDescription' => $page['description'],
            'canonicalUrl' => url('/' . $slug),
            'locale' => 'es',
            'trialDays' => (int) config('plans.trial_days', 14),
        ]);
    }
}
