# Plan: de Cashier a `colorful/saas-core` (billing)

Estado: **propuesta para aprobar** (28/11/2026). No se ha ejecutado nada. Decisión de Walter: opción 1 (quitar Cashier y migrar las suscripciones a las tablas `saas_`).

## 1. Por qué hay que quitar Cashier
El core exige `stripe/stripe-php ^20 || ^22`; Cashier 15.8 exige `^16.2`. Composer no puede resolverlos juntos (comprobado con `composer require colorful/saas-core --dry-run -W` sobre el `composer.lock` de Laravel 13).

## 2. Qué hay hoy (verificado en el código)
- Tablas Cashier: `subscriptions` (`user_id`, `name`, `stripe_id`, `stripe_status`, `stripe_plan`, `quantity`, `trial_ends_at`, `ends_at`) y `subscription_items`. En `users`: `stripe_id`, `card_brand`, `card_last_four`, `trial_ends_at`.
- Varias suscripciones por usuario, distinguidas por `name` (`config/billing.php` → `subscription_names`): `planqr_pro_mensual`, `planqr_pro_anual`, `planqr_plus_*`, `planqr_tvpik_1`, `planqr_tvpik_pack5`, `planqr_tvpik`, y los legacy `planqrmensual`/`planqranual`.
- Planes y límites en `config/plans.php` (free, pro, plus, franchise); precios Stripe en `config/billing.php` y `platform_settings`.
- Uso de Cashier en `User` (`Billable`), `App\Subscription`, `BillingController`, `PlatformBillingController`, `AccountSettingsController`, `UserDeletionService` (`cancelNow()`), `StripePriceService`, `UserPlanService`, `StripeWebhookSubscriptionListener` (evento `WebhookHandled`), `ExpireTrialsCommand`, `SendSubscriptionRemindersCommand`, correos de `Mail/Subscription`, la vista `vendor/cashier/receipt` y la ruta `stripe/webhook`.

## 3. Qué ofrece el core (verificado en `/home/user/colorboilerplate`)
- `saas_subscriptions`: `billable` (morph), `stripe_customer_id`, `stripe_subscription_id` (único), `plan_key`, `interval`, `status`, `quantity`, `trial_ends_at`, `current_period_end`, `cancel_at_period_end`, `canceled_at`, `grace_ends_at`, `open_billable_key` (único).
- Catálogo en datos: `saas_plans` (límites y funciones en JSON) y `saas_plan_prices`.
- Webhook propio (`POST billing/webhook` en el módulo billing), idempotente con `saas_stripe_events`, dunning, cupones y promos, facturación (`saas_invoices`).

## 4. Bloqueos a resolver ANTES de migrar
1. **Una sola suscripción abierta por cuenta.** `open_billable_key` (único) se construye como `tipo#id` del billable y solo existe si el estado está abierto. **Resuelto por ahora:** Walter confirma (28/11/2026) que ningún usuario tiene hoy plan y TVPik a la vez (dato aportado por Walter; no verificado por Claude contra la BD). Salvaguardas: el comando de migración **aborta o marca como conflicto** a cualquier usuario con más de una suscripción abierta, y la consulta de la fase 0 se repite justo antes del corte. Queda abierto cómo se permitirá en el futuro contratar ambas cosas (depende del bloqueo 2).
2. **TVPik por cantidad.** Verificado en los dos repos: Webnu (`TvpikScreenPricing`, `config/tvpik_pricing.php`) y tvpik.es (`StripeBillingService::createCheckoutSessionForScreens`) venden de 2 a 20 pantallas a 8/7/6 € por pantalla según el tramo, con −20 % en anual. Plus incluye 1 pantalla. Webnu crea hoy un precio Stripe nuevo en cada checkout (`createTvpikScreensPrice`) por el importe total y con cantidad 1.
   **Solución:**
   - **Suscripciones TVPik ya existentes:** se migran tal cual (`plan_key` `tvpik`, `quantity` 1 en Stripe y en `saas_subscriptions`). El nº de pantallas sigue en `users.tvpik_extra_screens`, que es dato de Webnu (dominio vertical, no del core). No se toca nada en Stripe.
   - **Nuevas altas y cambios de pantallas:** necesitan que el core cobre por cantidad con tramos. Queda como previo de H9 en el core (`colorboilerplate` PR #205): precio `per_unit` con tramos de volumen, checkout con `quantity` y cambio con prorrateo. Hasta que esté, el checkout TVPik de Webnu no se migra.
   - **Paso de precios únicos a un precio por tramos:** después, con permiso de Walter, se pasa cada suscripción TVPik al precio por tramos con `quantity` = pantallas, al renovar y sin prorrateo, para no cobrar dos veces.
3. **Nombres legacy** (`planqrmensual`, `planqranual`) y alias de plan (`plus→pro`, `unlimited→plus` en `plans.php`): hay que definir la tabla de equivalencias a `plan_key`.
4. **Datos manuales y de prueba:** `users.manual_plan_key`/`manual_plan_until`, `trial_ends_at`, `trial_plan_key`. El core tiene su propia lógica de prueba con anti-abuso (`saas_trial_identities`): hay que decidir cómo se traen las pruebas en curso sin dar días de más.
5. **Cambio de webhook en Stripe:** hoy apunta a `/stripe/webhook`. El core espera el suyo. Durante el cambio no puede haber dos receptores procesando los mismos eventos.

## 5. Mapeo de datos propuesto
| Origen (Cashier) | Destino (core) |
|---|---|
| `subscriptions.user_id` | `billable_type` = clase de `User`, `billable_id` |
| `users.stripe_id` | `stripe_customer_id` |
| `subscriptions.stripe_id` | `stripe_subscription_id` |
| `subscriptions.name` / `stripe_plan` | `plan_key` e `interval` (tabla de equivalencias, bloqueo 3) |
| `stripe_status` | `status` (revisar `unpaid`→`past_due`, `incomplete_expired`→`canceled`, según el core) |
| `quantity` | `quantity` (bloqueo 2) |
| `trial_ends_at` | `trial_ends_at` |
| `ends_at` | `canceled_at` / `cancel_at_period_end` según el caso |
| — | `current_period_end`: **no existe en Cashier**; se lee de Stripe (solo lectura) |
Las suscripciones **no cambian en Stripe**: mismos ids, mismos precios. La migración es solo de BD.

## 6. Fases (un PR por fase, todo en staging primero)
0. **Medición (solo lectura, la ejecuta Walter en producción o sobre una copia):**
   - `SELECT user_id, COUNT(*) FROM subscriptions WHERE stripe_status IN ('active','trialing','past_due') GROUP BY user_id HAVING COUNT(*) > 1;`
   - `SELECT name, stripe_status, COUNT(*) FROM subscriptions GROUP BY name, stripe_status;`
   - Eventos fallidos del webhook en Stripe y `App\Models\User` en `laravel.log` (relacionado con el PR #9).
1. **Base:** Laravel 13 desplegado y validado (PR #2→#4). Prerrequisito.
2. **Instalar el core sin billing** (`saas:install`, `saas:doctor`, módulos `admin` y `health`). Aquí sigue sin poder convivir con Cashier por stripe-php: se instala en la misma fase en que se retira Cashier (fase 4), o antes si el core separa la dependencia de Stripe (decisión sobre el core, no editable desde Webnu).
3. **Catálogo:** cargar `saas_plans`/`saas_plan_prices` desde `config/plans.php` y `price_catalog` (planes como datos), con los `stripe_price_id` actuales.
4. **Migración de suscripciones:** comando artisan idempotente con `--dry-run` por defecto, que lee `subscriptions` y escribe en `saas_subscriptions`, sin borrar nada de origen. Informe de filas migradas, descartadas y conflictos. **Antes: copia de la BD y de `public/img`.** Las tablas `subscriptions`/`subscription_items` se conservan (solo lectura) durante al menos un ciclo de facturación.
5. **Corte:** cambiar el endpoint del webhook en Stripe al del core (ventana corta; reintentos de Stripe cubren el hueco), retirar `Billable`/Cashier del `User`, sustituir `StripeWebhookSubscriptionListener` por los eventos del core, adaptar `BillingController`, el portal de facturación y `UserDeletionService`.
6. **Retirada de Cashier** (`composer remove laravel/cashier`) y limpieza, solo tras comprobar un ciclo real de cobro en producción.

## 7. Riesgos y reglas
- Es dinero y datos de clientes: **nada en producción sin backup previo y permiso explícito de Walter** (`CLAUDE.md`).
- Reconciliar contra Stripe antes y después: nº de suscripciones activas, MRR y estados por plan deben coincidir.
- Plan de vuelta atrás: como Cashier queda instalado hasta la fase 6 y las tablas antiguas no se tocan, volver implica restaurar el webhook anterior y el commit previo.
- Validar en MariaDB (staging), no solo en SQLite.
- Cada cambio en el core se pide en el repo `colorboilerplate` (brief + PR); no se edita el core desde Webnu.

## 8. Decisiones pendientes de Walter
1. Resultado de la consulta 2 de la fase 0 (recuento por nombre y estado) y repetir la consulta 1 justo antes del corte.
2. Aprobar el previo de H9 en el core (PR #205) y, después, el paso de las suscripciones TVPik al precio por tramos.
3. Cómo tratar las pruebas en curso (bloqueo 4).
4. Fecha de la ventana de corte del webhook.
