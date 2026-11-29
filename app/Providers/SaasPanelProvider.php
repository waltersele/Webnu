<?php

namespace App\Providers;

use App\Http\Middleware\VerifyCsrfToken;
use Colorful\Saas\Filament\SaasPanelPlugin;
use Filament\Actions\Action;
use Colorful\Saas\Modules\Admin\Http\Middleware\EnsureTwoFactorConfirmed;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel Filament del núcleo SaaS (CRM, audit, ajustes, salud) en /panel.
 * El panel propio de Webnu sigue en /admin; solo superadmins entran aquí (User::canAccessPanel)
 * y con 2FA confirmado (EnsureTwoFactorConfirmed).
 */
class SaasPanelProvider extends PanelProvider
{
    /**
     * Acciones del listado de usuarios del core que Webnu NO usa desde este panel:
     * - suspend/reactivate: Webnu suspende con UserSuspensionService (/admin/platform/users).
     * - scheduleDeletion: el borrado de cuentas pasa siempre por UserDeletionService, que guarda
     *   una copia verificada antes (regla permanente de CLAUDE.md). El borrado programado del
     *   core no la hace.
     */
    public const HIDDEN_USER_ACTIONS = ['suspend', 'reactivate', 'scheduleDeletion'];

    public function boot(): void
    {
        Action::configureUsing(function (Action $action): void {
            if (in_array($action->getName(), self::HIDDEN_USER_ACTIONS, true)) {
                $action->hidden();
            }
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('saas')
            ->path('panel')
            ->login()
            ->plugin(SaasPanelPlugin::make())
            // Funciones propias de Webnu en el mismo panel (las comunes las registra el plugin del núcleo).
            ->pages([\App\Filament\Pages\Dashboard::class])
            // Lo propio de Webnu primero; después los grupos comunes del núcleo.
            ->navigationGroups(['Webnu', 'Blog', 'CRM', 'Plataforma', 'Sistema'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="' . e(asset('css/webnu-panel.css')) . '?v=' . (is_file(public_path('css/webnu-panel.css')) ? filemtime(public_path('css/webnu-panel.css')) : 1) . '">'
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureTwoFactorConfirmed::class,
            ]);
    }
}
