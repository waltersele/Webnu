<?php

namespace App\Http\Controllers;

use App\Services\CartaExpress\CartaExpressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * «Tu carta en 1 minuto» (/tu-carta-gratis): el restaurante pide ver su carta montada.
 */
class CartaExpressController extends Controller
{
    public function __construct(private CartaExpressService $service) {}

    public function show(Request $request)
    {
        return view('carta-express.show', [
            'available' => $this->service->available(),
            'pageTitle' => 'Tu carta digital en 1 minuto, gratis | Webnu',
            'metaDescription' => 'Escribe el nombre de tu restaurante: lo buscamos en Google y te montamos tu carta digital con QR a partir de tu web. Gratis y sin tarjeta.',
            'canonicalUrl' => url('/tu-carta-gratis'),
            'noindex' => true,
            'locale' => 'es',
            'utm' => array_filter($request->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'city' => 'nullable|string|max:80',
        ]);

        try {
            return response()->json($this->service->search($data['name'], (string) ($data['city'] ?? '')));
        } catch (\Throwable $e) {
            Log::warning('carta-express: búsqueda fallida', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido buscar ahora mismo. Prueba en un momento.'], 503);
        }
    }

    public function build(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => 'required|string|regex:/^[a-f0-9]{20}$/']);

        try {
            return response()->json($this->service->build($data['id']));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('carta-express: no se pudo montar la carta', ['id' => $data['id'], 'error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido montar tu carta ahora mismo. Prueba en un momento.'], 503);
        }
    }
}
