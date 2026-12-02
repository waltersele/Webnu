# Comandos para ejecutar en el PC (Walter)

Todo en **PowerShell** (los comandos `ssh` con `$(...)` van entre comillas simples para que PowerShell no los interprete), desde `C:\webproject\Webnu\Webnu` salvo que se indique. Orden obligatorio: no saltes pasos. Nada toca producción hasta el paso 7.

> Reglas (CLAUDE.md): nunca `migrate:fresh`, `db:wipe`, borrados ni seeders contra producción. Antes de cualquier cambio de esquema en producción, copia de la BD y de `public/img`. Comprueba que tu `.env` local tiene `DB_HOST=127.0.0.1` (o sqlite) antes de ejecutar nada en local.

## 0. Requisitos una sola vez
```powershell
gh auth status            # si no: gh auth login
php -v                    # PHP 8.3
composer -V
```
Crea en GitHub un **token fine-grained de solo lectura** para `waltersele/colorboilerplate` (Settings → Developer settings → Fine-grained tokens → Repository access: solo colorboilerplate → Contents: Read-only). Lo usarás en los pasos 2 y 3. No lo pegues en chats.

## 0b. Comprobar YA el esquema de suscripciones de producción (solo lectura, urgente)
Webnu PR #18: con Cashier 15/16, los webhooks de Stripe no pueden guardar suscripciones si la tabla `subscriptions` no tiene `type` y `stripe_price`. Solo lee, no cambia nada. Entra al servidor (`ssh webnu.es` desde PowerShell, o el Terminal de cPanel) y pega esto en **bash**:
```bash
cd ~/public_html/webnu.es && php artisan tinker --execute='foreach (["subscriptions","subscription_items","users"] as $t) echo $t.": ".implode(",", Schema::getColumnListing($t)).PHP_EOL;'
```
- Si `subscriptions` **no** tiene `type` ni `stripe_price`, ningún alta nueva de Stripe se ha registrado en Webnu desde la subida a Cashier 15. Revisa en Stripe → Developers → Webhooks los eventos fallidos y dímelo antes de seguir.
- Repite con `~/public_html/staging.webnu.es` para staging.

## 1. Publicar el núcleo v0.20.0 (merge + etiqueta)
```powershell
gh api -X PUT repos/waltersele/colorboilerplate/pulls/206/merge -f merge_method=squash
$sha = gh api repos/waltersele/colorboilerplate/commits/main --jq .sha
gh api repos/waltersele/colorboilerplate/git/refs -f ref=refs/tags/v0.20.0 -f sha=$sha
gh api repos/waltersele/colorboilerplate/git/refs/tags/v0.20.0 --jq .object.sha   # comprobar
```
(Alternativa: en GitHub, «Squash and merge» en el PR #206 y crear la release `v0.20.0` sobre `main`.)

## 2. Pasar Webnu al núcleo publicado (^0.20)
Puedes decirle a Claude «hecho» tras el paso 1 y lo hace él. Si lo haces tú:
```powershell
cd C:\webproject\Webnu\Webnu
Select-String -Path .env -Pattern '^DB_HOST'          # debe ser 127.0.0.1 o sqlite
git fetch origin
git checkout core/adopcion-base
git pull
composer config --global github-oauth.github.com <TOKEN_SOLO_LECTURA>
composer require "colorful/saas-core:^0.20" -W --no-interaction
php artisan test                                       # esperado: 181 OK / 0 KO
git add composer.json composer.lock
git commit -m "chore(core): colorful/saas-core ^0.20 (release publicada)"
git push
$SHA = git rev-parse HEAD; $SHA                        # apúntalo: es el SHA para staging
```

## 3. Preparar el servidor (una vez)
```powershell
ssh webnu.es "php -v; php -m | grep -iE '^(intl|bcmath|sodium|zip)$'"
```
Deben salir las cuatro extensiones. Si falta alguna: cPanel → Select PHP Version (8.3) → Extensions → activarla.
```powershell
ssh webnu.es "composer config --global github-oauth.github.com <TOKEN_SOLO_LECTURA>"
ssh webnu.es "composer -V"
```
Si `composer` no existe en el servidor, usa el binario que usa `deploy.sh` (p. ej. `/opt/cpanel/composer/bin/composer`).

## 4. Desplegar en staging
```powershell
$SHA = "<SHA del paso 2>"
ssh webnu.es "git -C ~/webnu-staging fetch origin core/adopcion-base"
ssh webnu.es "cd ~/public_html/staging.webnu.es && env | grep -E 'SITE_ROOT|REPO_|STATE_FILE|DEPLOY_REF|SKIP_'"   # no debe salir nada inesperado
ssh webnu.es "cd ~/public_html/staging.webnu.es && DEPLOY_REF=$SHA ./scripts/deploy.sh --dry-run --full-rsync"
ssh webnu.es "cd ~/public_html/staging.webnu.es && nohup env DEPLOY_REF=$SHA ./scripts/deploy.sh --full-rsync --yes > ~/deploy-stg-core.log 2>&1 < /dev/null &"
ssh webnu.es "tail -n 80 ~/deploy-stg-core.log"        # repetir hasta que termine
```
`deploy.sh` hace el `mysqldump` de staging antes de migrar.

## 5. Comprobar staging
```powershell
ssh webnu.es "cd ~/public_html/staging.webnu.es && php artisan saas:doctor && php artisan migrate:status | grep -E 'saas_|two_factor'"
curl.exe -s -u "<usuario_basic>:<clave_basic>" https://staging.webnu.es/api/v1/health
```
Esperado: `saas:doctor en verde` y `{"status":"ok","version":"0.20.0"}`.

Checklist en el navegador (`docs/CORE-STAGING.md` y `docs/STAGING.md` §9):
- [ ] Login, registro («30 días de Pro gratis»), onboarding de 6 pasos.
- [ ] Crear sección y plato con precio `8,50` → se ve **8,50 €** en el panel y en la carta.
- [ ] Carta pública, PDF del QR, subida de imágenes, TVPik (stub), Stripe en modo test.
- [ ] Superadmin: menú «Panel de administración» → `/panel` → configurar 2FA (guarda los códigos de recuperación).
- [ ] `/panel/users`: columnas Plan/Facturación/Negocios; ficha con «Webnu · plan y facturación», pestaña Negocios, «Plan», «Entrar como el usuario», «Más acciones». No aparecen «Suspender» ni «Programar borrado» del núcleo.
- [ ] `/panel/analitica`, `/panel/plans` (y Cupones, Promociones), `/panel/comercial`, `/panel/blog`, `/panel/ajustes` y `/panel/marca` cargan. En Ajustes están las claves de antes (copiadas desde la configuración anterior). Guardar con un secreto vacío no lo borra.
- [ ] `/admin/platform` redirige a `/panel`. Un usuario normal en `/panel` → 403.

## 6. Ensayo de vuelta atrás en staging
```powershell
ssh webnu.es "cd ~/public_html/staging.webnu.es && ./scripts/deploy.sh --rollback --yes"
ssh webnu.es "cd ~/public_html/staging.webnu.es && php artisan --version"
# y volver a desplegar el SHA del paso 4
```

## 7. Producción (solo cuando staging esté validado)
1. Mergear en orden, **sin cambiar nada** (o pedir a Claude que lo haga):
   - Cadena: #15 (QR local) → #16 (arreglos admin) → #17 (MCP) → #18 (contratar planes + esquema Cashier) → #19 (embudo analytics).
   - Independiente: #20 (Tailwind compilado), sobre `core/adopcion-base`.
   - Después: `core/adopcion-base` → `main` (#2 → #3 → #4 → #14).
   - Antes de producción, en staging con Stripe en **modo test**: Ajustes → Plan → «Mejorar a Pro · mensual» → tarjeta `4242 4242 4242 4242` → al volver se ve la suscripción. Comprueba también el panel `/panel/embudo`.
2. Copias:
```powershell
ssh webnu.es 'mkdir -p ~/backups && tar czf ~/backups/img-$(date +%Y%m%d-%H%M).tgz -C ~/public_html/webnu.es/public img && ls -lh ~/backups | tail -3'
```
3. Desplegar el SHA de `main`:
```powershell
$PROD = gh api repos/waltersele/Webnu/commits/main --jq .sha; $PROD
ssh webnu.es "cd ~/public_html/webnu.es && DEPLOY_REF=$PROD ./scripts/deploy.sh --dry-run --full-rsync"
ssh webnu.es "cd ~/public_html/webnu.es && nohup env DEPLOY_REF=$PROD ./scripts/deploy.sh --full-rsync --yes > ~/deploy-prod-core.log 2>&1 < /dev/null &"
ssh webnu.es "tail -n 80 ~/deploy-prod-core.log"
```
4. Después del despliegue:
```powershell
ssh webnu.es "cd ~/public_html/webnu.es && php artisan saas:doctor"
ssh webnu.es "grep -c 'Models.User' ~/public_html/webnu.es/storage/logs/laravel.log"   # errores antiguos de Cashier (PR #9)
```
Revisa en el panel de Stripe → Developers → Webhooks si hay eventos fallidos de antes del PR #9.

## 7b. Claves y configuraciones: siempre en Ajustes del núcleo
Todas las claves y configuraciones se editan en **`/panel/ajustes`** (con 2FA), nunca en `.env`: correo, contacto, Stripe, Gemini, Google, TVPik, cartelería, pre-alta, content connector, medición, marca y Resend. Los logos y el favicon se suben en `/panel/marca` y se guardan en las mismas claves de marca del núcleo.

Activar los correos de marketing con Resend:
1. En Resend:
   - verificar el dominio `webnu.es`;
   - crear una API key con permiso de envío;
   - crear un webhook a `https://webnu.es/api/v1/marketing/resend/webhook` con los eventos de entrega, apertura, clic, rebote y queja.
2. Antes de nada, revisa en `/panel` → Marketing las campañas y los textos. Puedes pausar las que no quieras.
3. En `/panel/ajustes` → **Marketing**: pegar la API key y el secreto del webhook. El remitente por defecto es `Webnu <hello@webnu.es>`. **Con la clave guardada empieza el envío real**, y solo a quien lo ha aceptado. Si borras la clave, vuelve a solo registrar.

## 7c. Cobro con el núcleo (Stripe) — una vez, en staging y luego en producción
Planes, precios, cupones y promociones se gestionan en `/panel` → **Facturación** (Planes, Cupones, Promociones). Las claves de Stripe van en `/panel/ajustes` → **Facturación**.
1. `/panel/ajustes` → Facturación: clave publicable (`pk_…`) y secreta (`sk_…`). En staging, las de **modo test**.
2. En Stripe → Developers → Webhooks:
   - Crea el endpoint `https://<dominio>/api/v1/billing/webhook` con los eventos `checkout.session.completed`, `checkout.session.expired`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `customer.subscription.trial_will_end`, `invoice.paid` e `invoice.payment_failed`.
   - Copia su «Signing secret» (`whsec_…`) en Ajustes → Facturación.
   - **Desactiva el endpoint antiguo `/stripe/webhook`**: Webnu ya no lo atiende.
3. `/panel/plans`: revisa nombres, precios y límites de Free, Pro y Plus (vienen de la configuración anterior) y pulsa **«Sincronizar con Stripe»**. Ese botón llega con el núcleo 0.21. Hasta entonces, en el servidor: `php artisan saas:billing:sync`.
4. Prueba en staging: como cliente, Ajustes → Plan → «Mejorar a Pro · mensual» → tarjeta `4242 4242 4242 4242` → al volver, el plan es Pro. «Gestionar suscripción» abre el portal de Stripe.

## 8. Pendientes que no son de código
- Rotar la clave del Basic auth y de la BD de staging (se mostraron en un chat).
- Borrar `~/.htpasswds/webnu-staging` si ya no se usa: `ssh webnu.es "ls -la ~/.htpasswds/"` (comprobar antes de borrar).
- Shoow #2 (`fix/measurement-readcookie`): revisar y mergear en GitHub.
