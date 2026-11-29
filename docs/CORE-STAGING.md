# Webnu + `colorful/saas-core` en staging

Rama: `core/adopcion-base` (sobre `l13/paso-3-laravel-13`). Estado a 29/11/2026: **lista para staging**, no desplegada. No se ha tocado producción ni staging.

## Qué incluye
- Laravel 13.44, **Cashier 16.11** (antes 15.8; necesario porque el core exige `stripe/stripe-php` ^20 y Cashier 16.11 lo admite). El billing sigue en Cashier: el módulo `billing` del core está **apagado** (ver `docs/MIGRACION-BILLING-CORE.md`).
- `colorful/saas-core` **v0.19.0** con los módulos `admin`, `audit` y `health`.
- `App\User` implementa `HasSaasAccount` y `Billable` del core, 2FA del core (`HasTwoFactorAuthentication`), notas internas (`HasSaasUserNotes`) y `FilamentUser`.
- Panel Filament del core en **`/panel`**: solo superadmins de Webnu (rol `super-admin` o `platform.super_admin_emails`) y con **2FA obligatorio**. Marca Webnu. Enlace «Panel SaaS (2FA)» en el menú de Plataforma.
- En `/panel` se ocultan «Suspender», «Reactivar» y «Programar borrado»: Webnu suspende con `UserSuspensionService` y **solo borra cuentas con `UserDeletionService`** (copia verificada, regla de `CLAUDE.md`).
- Migraciones nuevas (solo añaden, no borran nada):
  - `saas_platform_settings`, `saas_admin_audit_logs`, `saas_user_notes`, `saas_addons`.
  - `users`: columnas `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` (solo si no existen).
  - Permisos: Webnu ya tiene las tablas de spatie desde 2020; la migración del core se sustituye por una que **no las recrea ni las toca**.
- Assets de Filament publicados en `public/{css,js,fonts}/filament` (van en el repo).

## Panel único (`/panel`)
Toda la administración está en el panel Filament del núcleo:
- **Usuarios (una sola sección):** la base del núcleo (nombre, email, notas internas, exportar CSV) más lo que suma Webnu con `App\Saas\Panel\WebnuUserExtension` (columnas de plan, facturación y negocios; filtros; ficha con plan y facturación, pestaña Negocios y acciones: plan manual, suscripción, suspender, comercial, superadmin, entrar como el usuario y borrado con copia). Mecanismo del núcleo: `saas.panel.extensions` (colorboilerplate #206).
- **Webnu:** Inicio (métricas), Analítica, Precios Stripe, Comercial y Configuración.
- **Blog:** Artículos y Categorías (modelo propio de Webnu; pasar al módulo `blog` del núcleo exige migrar artículos y va aparte).
- **Núcleo:** Usuarios (notas internas, exportar CSV), Auditoría, Estado, Complementos y 2FA.
- `/admin/platform/*` ya no tiene páginas: redirige a su equivalente en `/panel`. El área del restaurante (`/admin`: carta, secciones, QR, TVPik) no cambia.

## Versión del núcleo
`colorful/saas-core` **^0.22** (v0.22.0, 29/11/2026): cobro, ajustes, marketing, analítica y MCP del núcleo; el módulo `growth` (estrategia) queda apagado hasta empezar con campañas.

## Requisitos en el servidor (Walter)
1. **Extensiones PHP** que ahora exigen las dependencias: `intl`, `bcmath`, `sodium`, `zip` (además de las de siempre). Comprobar:
   ```bash
   ssh webnu.es "php -m | grep -iE '^(intl|bcmath|sodium|zip)$'"
   ```
   Deben salir las cuatro. Si falta alguna, activarla en cPanel → «Select PHP Version» → Extensions (PHP 8.3).
2. **Acceso de Composer al repo privado del core** (`github.com/waltersele/colorboilerplate`). `deploy.sh` ejecuta `composer install` en el servidor, así que necesita un token de GitHub **de solo lectura** para ese repo (fine-grained token: *Contents: Read-only*, solo `colorboilerplate`). Se guarda una vez en el servidor, fuera del repo:
   ```bash
   ssh webnu.es "composer config --global github-oauth.github.com <TOKEN>"
   ```
   (Si `composer` no está en el PATH, usar el mismo binario que usa `deploy.sh`.)
3. Nada nuevo en `.env` es obligatorio. Opcionales: `SAAS_PANEL_BRAND_NAME`, `SAAS_PANEL_PRIMARY_COLOR`.

## Despliegue en staging (desde PowerShell)
`deploy.sh` ya hace el `mysqldump` de la BD antes de migrar. Siempre por **SHA exacto** (el último de `core/adopcion-base`, indicado en el PR), como dice `docs/STAGING.md`.
```powershell
$SHA = "<SHA de core/adopcion-base>"

# 1. Ensayo (no cambia nada)
ssh webnu.es "cd ~/public_html/staging.webnu.es && DEPLOY_REF=$SHA ./scripts/deploy.sh --dry-run --full-rsync"

# 2. Despliegue real (en segundo plano: el hosting no tiene /dev/fd ni screen)
ssh webnu.es "cd ~/public_html/staging.webnu.es && nohup env DEPLOY_REF=$SHA ./scripts/deploy.sh --full-rsync --yes > ~/deploy-stg-core.log 2>&1 < /dev/null &"

# 3. Seguir el log
ssh webnu.es "tail -n 60 ~/deploy-stg-core.log"

# 4. Comprobaciones del core
ssh webnu.es "cd ~/public_html/staging.webnu.es && php artisan saas:doctor && php artisan migrate:status | grep -E 'saas_|two_factor'"
curl.exe -s -u "<usuario_basic>:<clave_basic>" https://staging.webnu.es/api/v1/health
```
Antes del paso 1, en esa misma carpeta: `env | grep -E 'SITE_ROOT|REPO_|STATE_FILE|DEPLOY_REF|SKIP_'` no debe mostrar nada inesperado (ver `docs/STAGING.md`).

## Checklist de staging (además de `docs/STAGING.md` §9)
- [ ] `php artisan saas:doctor` → «saas:doctor en verde».
- [ ] `GET /api/v1/health` → `{"status":"ok","version":"0.22.0"}`.
- [ ] Login de cliente, registro (debe decir «30 días de Pro gratis»), onboarding de 6 pasos, crear sección y plato con precio «8,50» (debe verse **8,50 €** en el panel y en la carta), carta pública, PDF del QR.
- [ ] Superadmin: `/admin/platform` igual que antes; menú «Panel SaaS (2FA)» → configurar 2FA con la app de autenticación → guardar los códigos de recuperación → `/panel/users`, `/panel/admin-audit-logs`, `/panel/estado`.
- [ ] En `/panel/users` **no** aparecen «Suspender» ni «Programar borrado».
- [ ] `/panel/users`: columnas Plan/Facturación/Negocios; ficha de un usuario con «Webnu · plan y facturación», pestaña Negocios (publicar/despublicar), «Plan», «Entrar como el usuario» y «Más acciones».
- [ ] `/panel/analitica`, `/panel/plans` (y Cupones, Promociones), `/panel/comercial`, `/panel/blog`, `/panel/ajustes` y `/panel/marca` cargan. En Ajustes aparecen las claves que había (correo, Stripe, Gemini, Google, TVPik…). Guardar un secreto vacío no lo borra.
- [ ] `/admin/platform` redirige a `/panel`.
- [ ] Un cliente normal en `/panel` → 403.
- [ ] Stripe en modo test: alta y portal de facturación (Cashier 16).
- [ ] Rollback: `./scripts/deploy.sh --rollback` vuelve al SHA anterior (código + vendor). Las tablas `saas_*` y columnas 2FA quedan en la BD; no molestan a la versión anterior.

## Verificado en local (SQLite)
- 181 tests OK / 0 KO.
- Recorrido automático con navegador (escritorio y móvil) de todas las rutas GET como invitado y superadmin, más los flujos de registro, onboarding, sección y plato, carta pública, QR, 2FA y panel. Sin errores 500 ni errores JS propios tras las correcciones.
- **No verificado:** MariaDB (solo staging lo valida), envío real de correo, Stripe real, TVPik real.

## Avisos para el core (no se ha editado el core desde Webnu)
1. La migración `create_saas_permission_tables` falla si el producto ya tiene spatie/laravel-permission (Webnu, y probablemente tvpik/Sonartop): debería comprobar `Schema::hasTable`.
2. `docs/ADOPTION.md` no menciona `HasSaasUserNotes`; sin él, la ficha de usuario del panel da 500 y `saas:doctor` no lo detecta.
3. Columna «Suspendido» del listado de usuarios: el «no suspendido» sale como check en rojo (parece un error).
4. Tras activar el 2FA, el panel vuelve a pedir el código al navegar.
5. El avatar del panel usa `ui-avatars.com` (servicio externo).
6. ~~El producto no podía quitar acciones del listado de usuarios~~: resuelto con `hiddenActions()`/`hiddenColumns()`/`hiddenFilters()` de la extensión.
7. ~~El producto no podía ampliar «Usuarios» del núcleo~~: resuelto con las extensiones de producto (`ResourceExtension`, colorboilerplate #206). Webnu ya no tiene sección «Clientes» aparte.

## Conectar Claude a Webnu (MCP)
Con `mcp` y `keys` activos, el servidor MCP está en `https://<dominio>/api/v1/mcp` con estas herramientas de Webnu (solo lectura, sin datos personales en las de plataforma):
- `webnu_growth_summary` (superadmin): clientes, prueba, pago, impagos, MRR, embudo, origen de altas, vistas de carta.
- `webnu_accounts_segment` (superadmin): cuentas por segmento (prueba, prueba que acaba, pago, free, impago, suspendida, onboarding incompleto, sin carta publicada), sin email ni nombre.
- `webnu_menus_list`: las cartas de la propia cuenta.

Crear la clave: con el núcleo 0.21 en «Panel → Claves de API» (superadmin con 2FA). Mientras tanto, en el servidor:
```bash
php artisan tinker --execute='$u=App\User::where("email","TU_EMAIL")->first(); echo app(Colorful\Saas\Modules\Keys\ApiKeyCatalog::class)->create($u,"Claude",["mcp:read"],0)->secret();'
```
El secreto sale una vez: guárdalo en el conector MCP de Claude (cabecera `X-Api-Key`).

