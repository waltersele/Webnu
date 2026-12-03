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

    public function show()
    {
        return view('asistente-ia.show', [
            'pageTitle' => 'Cambia tu carta hablando con tu IA: Claude, ChatGPT y Gemini | Webnu',
            'metaDescription' => 'Conecta tu carta digital de Webnu con Claude, ChatGPT o Gemini y pídele cambios en lenguaje normal: precios, platos, secciones o una carta nueva. Tú apruebas cada cambio.',
            'canonicalUrl' => url('/asistente-ia'),
            'locale' => 'es',
            'mcpUrl' => self::mcpUrl(),
        ]);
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
