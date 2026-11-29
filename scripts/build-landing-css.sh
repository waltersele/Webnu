#!/usr/bin/env bash
# Compila el Tailwind de la web pública en public/css/landing-tailwind.css.
# Ejecutar tras añadir o cambiar clases de Tailwind en vistas públicas
# (landing, blog, registro, pre-alta, legales) y subir el CSS resultante.
# No añade dependencias al proyecto: instala versiones fijas en .cache/tailwind.
set -euo pipefail
cd "$(dirname "$0")/.."

TOOLS=.cache/tailwind
if [ ! -x "$TOOLS/node_modules/.bin/tailwindcss" ]; then
  mkdir -p "$TOOLS"
  npm install --prefix "$TOOLS" --no-save --no-audit --no-fund \
    tailwindcss@3.4.17 @tailwindcss/forms@0.5.9 @tailwindcss/container-queries@0.1.1
fi

NODE_PATH="$TOOLS/node_modules" "$TOOLS/node_modules/.bin/tailwindcss" \
  -c tailwind.landing.config.js \
  -i resources/css/landing-tailwind.css \
  -o public/css/landing-tailwind.css \
  --minify
echo "OK: public/css/landing-tailwind.css ($(wc -c < public/css/landing-tailwind.css) bytes)"
