# Paso a producción: Webnu con el núcleo (saas-core 0.24.2) y Laravel 13

Este documento acompaña a la PR `release/produccion-core → main`. Ningún paso se hace sin que Walter lo apruebe.

## Qué sube a producción
- **Laravel 10 → 13.** Es la cadena de PRs #2, #3, #4 y #14, que ya está entera en `core/adopcion-base`.
- **colorful/saas-core 0.24.2** y el panel único en `/panel`. `/admin/platform` desaparece.
- **Cobro con el billing del núcleo.** Cashier deja de usarse en el flujo, y el webhook pasa a `/api/v1/billing/webhook`.
- **Claves y configuración en Ajustes del núcleo.** Se copian solas desde la tabla antigua.
- **Marketing del núcleo, analítica de embudo, MCP y claves de API.**

## Migraciones que correrán
Ninguna borra ni cambia datos existentes. Lo único que borra está en los métodos `down()`, que no se ejecutan.
- **Del núcleo:** tablas nuevas `saas_*` (facturación, marketing, analítica, ajustes, auditoría…).
- **De Webnu:**
  - `create_saas_platform_settings_table`, `create_personal_access_tokens_table`, `create_saas_permission_tables`: tablas nuevas.
  - `add_two_factor_columns_to_users_table`: tres columnas nuevas en `users`, que admiten vacío.
  - `align_subscriptions_with_cashier_15`: columnas nuevas en `subscriptions`; copia valores solo donde el destino está vacío.
  - `install_webnu_marketing_sequences`, `seed_webnu_plan_catalog`: datos iniciales; no pisan datos existentes.
  - `copy_webnu_settings_to_core_store`, `fill_empty_core_settings_from_legacy`: copian la configuración al núcleo; la tabla antigua no se toca.

## Antes de desplegar (Walter, por PuTTY)
1. **Copia de `public/img`.** `deploy.sh` no la toca, pero tampoco la copia, y la regla del proyecto la exige:
   ```bash
   cd ~/public_html/webnu.es && tar czf ~/backup-img-$(date +%Y%m%d-%H%M).tar.gz public/img && ls -lh ~/backup-img-*.tar.gz | tail -1
   ```
2. **Clave de huellas de la prueba gratuita** en el `.env` de producción. Sin ella, el checkout no da días de prueba:
   ```bash
   cd ~/public_html/webnu.es && grep -q '^SAAS_BILLING_TRIAL_IDENTITY_KEY=' .env || echo "SAAS_BILLING_TRIAL_IDENTITY_KEY=$(openssl rand -hex 32)" >> .env
   ```
3. **¿Producción tiene contraseña (Basic auth)?** Si la tiene, hay que dejar pasar `POST /api/v1/billing/webhook` como en staging.

La copia de la base de datos la hace `deploy.sh` antes de migrar.

## Despliegue (Claude, con la aprobación de Walter en GitHub)
1. Fusionar esta PR en `main`.
2. Workflow **Deploy**, `target=production`, **ensayo** (`dry_run=true`) con el SHA de `main`. GitHub pide la aprobación de Walter (entorno `production`). El ensayo no cambia nada y enseña qué archivos y migraciones se aplicarán.
3. Revisar juntos el ensayo.
4. Workflow **Deploy** real (`dry_run=false`), con otra aprobación de Walter. Pone el sitio en mantenimiento, copia la base de datos, migra, limpia cachés y lo vuelve a abrir. Dura unos minutos.

## Después de desplegar
1. **Comprobaciones (Claude):**
   - `saas:doctor` sin avisos;
   - portada, login, registro, una carta pública y `/panel/login` responden 200;
   - en el log no hay errores nuevos.
2. **Stripe en modo real (Walter, con ayuda de Claude):**
   - En Ajustes → Facturación, confirmar que están las claves **live** (`pk_live`/`sk_live`): se copian de la configuración antigua.
   - Crear el webhook live hacia `https://webnu.es/api/v1/billing/webhook` con los 8 eventos del núcleo y pegar su `whsec_` en Ajustes.
   - Desactivar el webhook antiguo hacia `https://webnu.es/stripe/webhook`: esa ruta ya no existe.
   - En Planes, pulsar «Sincronizar con Stripe» para crear en Stripe real los productos y precios de Pro y Plus.
3. **Verificación en dos pasos:** el superadmin la configura al entrar en `/panel` (QR).
4. **Revisar en Ajustes** Resend, Google y Gemini (se copian de la configuración antigua).

## Vuelta atrás
- **Código:** `./scripts/deploy.sh --rollback` en el servidor. Restaura el SHA y el `vendor/` anteriores.
- **Base de datos:** copia en `storage/backups/db-AAAAMMDD-HHMMSS.sql.gz`, hecha por `deploy.sh` antes de migrar.
- **Imágenes:** la copia `~/backup-img-*.tar.gz` del paso previo.
