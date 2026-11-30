# Webnu: análisis de funciones, encaje con el núcleo y mejoras (29/11/2026)

## Qué se ha analizado y qué no
- **Revisado de verdad (local, Laravel 13 + núcleo, navegador real):** las 68 rutas GET como invitado y superadmin, escritorio y móvil; registro, onboarding de 6 pasos, secciones y platos, carta pública, PDF del QR, plataforma completa y panel `/panel` con 2FA. Los fallos encontrados se corrigieron (PR #11, #12, #14).
- **Revisado en el código (sin ejecutar con datos reales):** el inventario de servicios, comandos y controladores frente a los módulos del núcleo (tabla de abajo).
- **No revisado:** comportamiento con datos y volumen de producción, MariaDB, envío real de correo, Stripe real, TVPik real, escaneo IA real (Gemini), rendimiento. Eso se valida en staging.

## Funciones de Webnu frente al núcleo
**Verticales (se quedan en Webnu):** cartas, secciones, platos, alérgenos, plantillas y temas, menús, traducción de cartas, escaneo IA de cartas, QR y PDF, TVPik y cartelería, demos y pre-alta comercial, red comercial (`/comercial`), URLs públicas y redirecciones.

**Comunes (Webnu tiene su versión; el núcleo ya tiene módulo):**

| Webnu hoy | Módulo del núcleo | Recomendación | Riesgo |
|---|---|---|---|
| Suscripciones con Cashier, `UserPlanService`, planes en `config/plans.php` | `billing` + `entitlements` (planes como datos) | Plan ya escrito en `docs/MIGRACION-BILLING-CORE.md`; depende de H13 (cobro por cantidad) | Alto: dinero |
| `LifecycleMailer` (bienvenida, carta publicada, suscripción) y recordatorios de prueba | `marketing` (secuencias: bienvenida, atascado, activación, prueba, abandono, impago, win-back, reactivación) | Activar `marketing` y pasar los textos de Webnu a plantillas; retirar los comandos propios al comprobar envíos | Medio: correos a clientes |
| Analítica propia (beacon, `platform_analytics_*`, proxy de Plausible) y consentimiento (`MeasurementSettingsService`) | `analytics` (eventos, embudo, atribución, consentimiento, GA4/Meta) | Emitir los eventos del núcleo (`signed_up`, `activated`= carta publicada, `subscribed`…) y mantener la analítica propia hasta comparar cifras | Bajo |
| Blog propio (`BlogPost`) y Content Connector | `blog` (+ connector firmado) | Migrar con `saas:blog:import` (dry-run, 301, copia) | Medio: SEO |
| `sitemap.xml`, `robots.txt` propios | `seo` | Tras el blog | Bajo |
| Ajustes de plataforma (Gemini, SMTP, Stripe, Google…) | `settings` + integraciones (gemini, google_oauth…) | **Hecho (PR ajustes del núcleo):** todo en `/panel/ajustes`; claves propias como complementos del producto | — |
| Suspensión propia (`suspended_at`) | `admin` (suspensión del núcleo) | Mantener la de Webnu (enganchada al núcleo vía `isSaasSuspended`) | — |
| Borrado de cuentas con copia verificada (`UserDeletionService`) | `auth` (borrado programado, **sin copia**) | Proponer al núcleo la copia verificada antes de purgar (mejora para todos los SaaS) | Alto: datos |
| Impersonación propia (sesión) | `admin` (impersonación API) | Unificar más adelante | Bajo |
| Pre-alta (ingesta de leads) | `analytics` (LeadCapture/LeadForm) | Valorar; hoy es vertical (demo de carta) | — |
| Escaneo IA (cupos por plan) | `ai_usage` + `entitlements` | Registrar consumo en `ai_usage` | Bajo |
| — (no existe) | `notifications` (avisos in-app), `support` (tickets), `invoicing` (facturas ES), `mcp` (Claude/ChatGPT), `backups`, `observability` | Activar `mcp`+`keys` (necesario para la skill de crecimiento), luego `support` y `notifications` | Bajo |

## Mejoras detectadas (no corregidas aún)
**Producto y confianza**
- Landing: correo `hola@` vs `hello@`; «+18 % ticket medio» y «sube el ticket medio» sin respaldo; «+500 hosteleros» vs contador fijo «542+»; mensaje del carrusel (idiomas por plan, TV en Plus/Pro); pie en catalán. Decisión de Walter.
- El QR del paso final del onboarding se genera en un servicio externo (`api.qrserver.com`): dependencia y envío de la URL a terceros. El núcleo ya trae `chillerlan/php-qrcode`: generar el QR en el propio servidor.
- Pestaña «Platos de la carta» truncada en móvil («Platos de l…»).

**Técnicas**
- La web pública carga **Tailwind desde su CDN de desarrollo** (`cdn.tailwindcss.com`), que Tailwind desaconseja en producción (rendimiento y parpadeo): compilar el CSS.
- Mezcla de librerías en el admin: Bootstrap 4.5 (stackpath) y 4.6 (cdnjs) junto a Bootstrap 5 (DataTables), jQuery UI, Tabler Icons `@latest` sin versión fija. Unificar y fijar versiones.
- `/welcome` lanza error de Stripe si no hay clave pública (staging/local).
- El proxy `stats/js/script.js` (Plausible) responde 502 si no está configurado.
- Los demos públicos dependen de datos sembrados (`ProductionDemoSeeder`).

## Orden recomendado
1. Staging y producción de lo ya hecho (`docs/COMANDOS-PC.md`).
2. Activar `mcp` + `keys` (Claude con datos reales; habilita la skill `crecimiento-saas`).
3. `marketing` sustituyendo los correos propios de ciclo de vida.
4. Emitir los eventos de `analytics` (embudo común con el resto de SaaS).
5. Blog → núcleo (+ `seo`).
6. Billing → núcleo, tras H13 y con el plan aprobado.
7. QR propio, CSS compilado y limpieza de librerías del admin.
