# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Dueños y encargados de bares y restaurantes pequeños y medianos, sobre todo en España. Llevan el local, no tienen equipo técnico y miran el móvil entre servicio y servicio. Su trabajo: tener la carta al día (precios, platos, alérgenos) y que el cliente la vea en el móvil escaneando un QR.

## Product Purpose
Webnu convierte la carta de un local en una carta digital con QR: se crea a partir de una foto de la carta, con alérgenos, fotos, traducciones, PDF para imprimir y pantallas de TV (tvpik). Se cambia desde el panel sin reimprimir. Éxito: el local publica su carta y la mantiene viva; los que necesitan más pasan a Pro o Plus.

## Positioning
Carta digital pensada para hostelería que se edita sin esfuerzo. El asistente de IA (servidor MCP propio) permite cambiar la carta hablando con Claude, ChatGPT o Gemini; la IA solo crea borradores que el dueño acepta en el panel («Propuestas»).

## Operating Context
- Web pública multilingüe (es, en, ca, fr, de, it, pt) y panel de cliente en español.
- Planes: Gratis, Pro y Plus; prueba gratuita que cuenta como Pro.
- El asistente de IA es solo de Pro y Plus. Dirección del conector: `https://webnu.es/api/v1/mcp` (OAuth).
- Gemini: hoy solo permite conectores propios en EE. UU.

## Capabilities and Constraints
- Herramientas del asistente: listar cartas, ver una carta y proponer cambios (producto, precios, sección, carta nueva). Nada se publica sin aceptar.
- Stack: Laravel + Blade; la web pública usa Tailwind compilado (`landing.partials.tailwind-css`), con el menú y el encabezado compartidos.
- Sin datos públicos de uso, clientes ni testimonios del asistente todavía: no se inventan.

## Brand Commitments
- Nombre: Webnu (webnu.es). Logo en `partials.brand-logo`.
- Tono: cercano, directo, en tú; sin tecnicismos para el dueño del local.
