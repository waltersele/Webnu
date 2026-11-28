# Webnu — Reglas permanentes para agentes (Claude Code)

Estas reglas son obligatorias en toda sesión. Ante la duda, **parar y preguntar a Walter**.

## Datos de usuarios y producción
- **Nunca borrar usuarios** (ni sus empresas, cartas, secciones, productos o suscripciones) sin una copia de seguridad verificada antes.
- Prohibido `delete`, `truncate`, `migrate:fresh`, `migrate:rollback`, `db:wipe`, seeders destructivos o scripts de limpieza contra producción. Incluye los usuarios de prueba (`@webnu.test`, "QA Cursor").
- Ningún comando puede apuntar a la BD de producción desde un equipo local. Comprueba `DB_HOST` en `.env`: si no es `127.0.0.1` o sqlite, **para y pregunta a Walter**.
- No desplegar ni tocar producción ni staging sin que Walter lo pida.
- Antes de cualquier cambio de esquema en producción: copia de la BD y de `public/img`.

## Flujo de trabajo
- Un PR por cambio, desde una rama propia contra `main`. Nunca push a `main`.
- Commits con los trailers `Co-Authored-By` y `Claude-Session` indicados por la sesión.
- Despliegue solo con `scripts/deploy.sh` (ver `docs/STAGING.md`), y únicamente cuando Walter lo pida.
- Tests en local antes de dar por lista una tarea (`php artisan test`). Los tests usan SQLite en memoria; producción es MariaDB, así que lo que importa se valida en staging.
