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
    public const LOCALE_PATHS = [
        'es' => '/asistente-ia',
        'en' => '/en/ai-assistant',
        'fr' => '/fr/assistant-ia',
        'de' => '/de/ki-assistent',
        'it' => '/it/assistente-ia',
        'ca' => '/ca/assistent-ia',
    ];

    /** Nombre de ruta de la página en un idioma (el español conserva «ai-assistant.show»). */
    public static function routeName(string $locale): string
    {
        return $locale === 'es' ? 'ai-assistant.show' : 'ai-assistant.show.' . $locale;
    }

    /** URL de la página para un idioma de la web; inglés si no hay versión. */
    public static function urlFor(?string $locale): string
    {
        $locale = array_key_exists((string) $locale, self::LOCALE_PATHS) ? $locale : 'en';

        return route(self::routeName($locale));
    }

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

    public function admin(Request $request)
    {
        return view('admin.asistente-ia', [
            'mcpUrl' => self::mcpUrl(),
            'hasPaidPlan' => AssistantAccess::userHasPaidPlan($request->user()),
            'applyFromChat' => (bool) $request->user()->ai_apply_from_chat,
        ]);
    }

    /** Cómo se aceptan los cambios: solo en el panel (por defecto) o también diciendo «sí» en el chat. */
    public function updateMode(Request $request): RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:proposals,chat']]);

        if (session()->has('impersonator_id')) {
            return back()->with('error', 'Estás viendo la cuenta como administrador: este ajuste solo lo cambia el propio usuario.');
        }

        $user = $request->user();
        $user->forceFill(['ai_apply_from_chat' => $data['mode'] === 'chat'])->save();

        return back()->with('success', $data['mode'] === 'chat'
            ? 'Hecho. Tu asistente podrá aplicar los cambios cuando le digas «sí» en el chat.'
            : 'Hecho. Los cambios del asistente te esperarán en Propuestas hasta que los aceptes.');
    }

    public const BANNER_COOKIE = 'wn_ai_banner_closed';

    /** Cerrar el aviso del panel: cookie de un año, sin tocar la base de datos. */
    public function dismissBanner(Request $request): RedirectResponse
    {
        return back()->withCookie(cookie(self::BANNER_COOKIE, '1', 60 * 24 * 365));
    }
}
