<?php

namespace App\Http\Controllers;

use App\Services\CartaExpress\BudgetReachedException;
use App\Services\Platform\PlatformAnalyticsRecorder;
use App\Services\CartaExpress\CartaExpressService;
use App\Services\CartaExpress\HumanCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * «Tu carta en 1 minuto» (/tu-carta-gratis): el restaurante pide ver su carta montada.
 */
class CartaExpressController extends Controller
{
    public function __construct(private CartaExpressService $service, private HumanCheck $human) {}

    private function captchaFailed(): JsonResponse
    {
        return response()->json(['message' => 'Confirma que no eres un robot y vuelve a intentarlo.', 'captcha' => true], 422);
    }

    public function show(Request $request)
    {
        return view('carta-express.show', [
            'available' => $this->service->available(),
            'captchaSiteKey' => $this->human->enabled() ? $this->human->siteKey() : null,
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
        if (! $this->human->passes($request)) {
            return $this->captchaFailed();
        }

        try {
            $this->track('search');

            return response()->json($this->service->search($data['name'], (string) ($data['city'] ?? '')));
        } catch (BudgetReachedException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        } catch (\Throwable $e) {
            Log::warning('carta-express: búsqueda fallida', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido buscar ahora mismo. Prueba en un momento.'], 503);
        }
    }

    public function build(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => 'required|string|regex:/^[a-f0-9]{20}$/']);
        if (! $this->human->passes($request)) {
            return $this->captchaFailed();
        }

        try {
            $result = $this->service->build($data['id']);
            $this->track($result['status'] === 'ok' ? 'menu_ready' : 'no_menu');

            return response()->json($result);
        } catch (BudgetReachedException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('carta-express: no se pudo montar la carta', ['id' => $data['id'], 'error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido montar tu carta ahora mismo. Prueba en un momento.'], 503);
        }
    }

    /** Fotos (hasta 4, hechas con el móvil o subidas) o un PDF de la carta. */
    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'id' => ['nullable', 'string', 'regex:/^[a-f0-9]{20}$/'],
            'files' => 'required|array|min:1|max:4',
            'files.*' => 'required|file|max:10240|mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf',
        ], [
            'files.required' => 'Haz una foto a tu carta o sube el PDF.',
            'files.max' => 'Sube como mucho 4 fotos.',
            'files.*.max' => 'Cada archivo puede pesar como mucho 10 MB.',
            'files.*.mimetypes' => 'Sube fotos (JPG, PNG, WEBP o HEIC) o un PDF.',
        ]);

        if (! $this->human->passes($request)) {
            return $this->captchaFailed();
        }

        $files = $request->file('files');
        $pdfs = array_filter($files, fn ($f) => $f->getMimeType() === 'application/pdf');
        if ($pdfs !== [] && count($files) > 1) {
            return response()->json(['message' => 'Sube un solo PDF, o hasta 4 fotos.'], 422);
        }
        $total = array_sum(array_map(fn ($f) => (int) $f->getSize(), $files));
        if ($pdfs === [] && $total > 18 * 1024 * 1024) {
            return response()->json(['message' => 'Las fotos pesan demasiado juntas. Prueba con menos fotos.'], 422);
        }

        $paths = [];
        foreach ($files as $file) {
            $path = tempnam(sys_get_temp_dir(), 'carta-up');
            $file->move(dirname($path), basename($path));
            $paths[] = $path;
        }

        try {
            $result = $this->service->fromUpload($data['name'], $data['id'] ?? null, $paths);
        } catch (BudgetReachedException $e) {
            foreach ($paths as $path) {
                @unlink($path);
            }

            return response()->json(['message' => $e->getMessage()], 503);
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                @unlink($path);
            }
            Log::warning('carta-express: no se pudo leer la carta subida', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No hemos podido montar tu carta ahora mismo. Prueba en un momento.'], 503);
        }

        $this->track('upload');
        if ($result['status'] === 'ok') {
            $this->track('menu_ready');
        }
        if ($result['status'] === 'unreadable') {
            return response()->json(['message' => 'No hemos podido leer la carta en la foto. Prueba con más luz, más cerca y la carta entera en la imagen.'], 422);
        }

        return response()->json($result);
    }

    /** Embudo en la analítica propia (Panel → Gasto de IA → ROI). */
    private function track(string $step): void
    {
        try {
            app(PlatformAnalyticsRecorder::class)->increment('carta_express', $step);
        } catch (\Throwable) {
            // La analítica nunca rompe el flujo.
        }
    }
}
