<?php

namespace App\Http\Controllers;

use App\Mcp\AssistantAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Asistente de IA (MCP): instrucciones para conectar Webnu con Claude, ChatGPT o Gemini.
 * /asistente-ia es la página pública; /admin/asistente-ia, la del panel con el estado del plan.
 */
class AiAssistantController extends Controller
{
    public const MCP_PATH = '/api/v1/mcp';

    public static function mcpUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . self::MCP_PATH;
    }

    /** Direcciones públicas por idioma (hreflang). */
    public const LOCALE_PATHS = ['es' => '/asistente-ia', 'en' => '/en/ai-assistant'];

    public function show(string $locale = 'es')
    {
        $locale = array_key_exists($locale, self::LOCALE_PATHS) ? $locale : 'es';
        app()->setLocale($locale);

        return view('asistente-ia.show', [
            'pageTitle' => __('ai_assistant.meta.title'),
            'metaDescription' => __('ai_assistant.meta.description'),
            'canonicalUrl' => url(self::LOCALE_PATHS[$locale]),
            'alternateLocaleUrls' => array_map(fn ($path) => url($path), self::LOCALE_PATHS),
            'xDefaultUrl' => url(self::LOCALE_PATHS['es']),
            'locale' => $locale,
            'mcpUrl' => self::mcpUrl(),
        ]);
    }

    public function showEnglish()
    {
        return $this->show('en');
    }

    public function admin(Request $request)
    {
        return view('admin.asistente-ia', [
            'mcpUrl' => self::mcpUrl(),
            'hasPaidPlan' => AssistantAccess::userHasPaidPlan($request->user()),
        ]);
    }

    public const BANNER_COOKIE = 'wn_ai_banner_closed';

    /** Cerrar el aviso del panel: cookie de un año, sin tocar la base de datos. */
    public function dismissBanner(Request $request): RedirectResponse
    {
        return back()->withCookie(cookie(self::BANNER_COOKIE, '1', 60 * 24 * 365));
    }
}
