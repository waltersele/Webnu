<?php

namespace App\Http\Controllers;

use App\MenuPreRegistration;
use App\Services\AllergenMenu\AllergenMenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * /carta-alergenos: generador gratuito de carta de alérgenos (búsquedas «carta/tabla/plantilla
 * de alérgenos»). Es la URL dueña de esa intención; el blog de alérgenos enlaza aquí.
 */
class AllergenMenuController extends Controller
{
    public function __construct(private AllergenMenuService $service) {}

    public function show()
    {
        return view('carta-alergenos.show', [
            'pageTitle' => 'Carta de alérgenos gratis: crea tu tabla de alérgenos en PDF | Webnu',
            'metaDescription' => 'Crea gratis la carta de alérgenos de tu bar o restaurante: marca los 14 alérgenos de cada plato y descarga la tabla en PDF con código QR. Sin registro.',
            'canonicalUrl' => url('/carta-alergenos'),
            'locale' => 'es',
            'catalog' => AllergenMenuService::catalog(),
            'maxDishes' => AllergenMenuService::MAX_DISHES,
            'retentionDays' => (int) config('pre_alta.retention_days', 20),
            'trialDays' => (int) config('plans.trial_days', 14),
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $slugs = implode(',', array_keys(AllergenMenuService::catalog()));
        $data = $request->validate([
            'restaurant_name' => 'required|string|min:2|max:120',
            'dishes' => 'required|array|min:1|max:' . AllergenMenuService::MAX_DISHES,
            'dishes.*.name' => 'nullable|string|max:160',
            'dishes.*.section' => 'nullable|string|max:80',
            'dishes.*.allergens' => 'nullable|array|max:14',
            'dishes.*.allergens.*' => 'string|in:' . $slugs,
        ]);

        try {
            $created = $this->service->create($data['restaurant_name'], $data['dishes']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('carta-alergenos: no se pudo crear', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido crear tu carta ahora mismo. Prueba en un momento.'], 503);
        }

        return response()->json([
            'pdf_url' => URL::temporarySignedRoute('carta-alergenos.pdf', now()->addDays(7), ['registration' => $created['id']]),
            'public_url' => $created['public_url'],
            'claim_url' => $created['claim_url'],
        ]);
    }

    public function pdf(MenuPreRegistration $registration)
    {
        abort_unless(($registration->source_meta['source'] ?? null) === 'carta_alergenos', 404);

        return response($this->service->pdf($registration), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="carta-alergenos.pdf"',
            'Cache-Control' => 'private, max-age=0',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
