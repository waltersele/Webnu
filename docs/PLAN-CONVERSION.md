# Plan de conversión de Webnu

Objetivo: que más registros prueben las funciones Pro y paguen. Decisiones de Walter (01/12/2026):
- prueba de **14 días** de Pro, que al acabar baja a Free sin bloquear la cuenta;
- **sin tarjeta** al empezar;
- landings por búsqueda incluidas en el plan.

## Estudio de mercado (Google España, DataForSEO, nov. 2026)

**Búsquedas al mes:**

| Búsqueda | Búsquedas/mes | CPC aprox. |
|---|---|---|
| carta digital | 480 | 1,65 € |
| carta digital restaurante | 210 | 2,44 € |
| carta qr | 170 | 2,16 € |
| qr restaurante | 170 | 1,91 € |
| diseño carta restaurante | 170 | 0,56 € |
| menu digital | 110 | 3,04 € |
| carta alergenos restaurante | 110 | 0,49 € |
| traducir carta restaurante | 90 | 3,21 € |
| menu qr | 90 | 2,60 € |
| codigo qr carta restaurante | 70 | 2,10 € |
| plantilla carta restaurante | 70 | 0,64 € |
| carta digital gratis | 70 | 2,91 € |
| carta qr restaurante | 50 | 9,16 € |

**Búsquedas de marca de la competencia:** Bakarta 720/mes, NordQR 390/mes, CartaQR 30/mes.

**Quién sale en Google para «carta digital restaurante»:**
- tucartadigital.com, menuforma.com, mibaronline.com, micartaonline.com, cartaderestaurante.es, aunte.es y hosteltpv.es;
- en imágenes, además, caarta.es;
- Webnu no aparece en los 10 primeros.

**Conclusiones:**
1. **El mercado de búsqueda es pequeño:** unas 2.000 búsquedas al mes entre todas. El SEO dará un goteo constante de registros, no un aluvión, y conviene sumarlo a la venta directa (comerciales y pre-alta) y al efecto «Hecho con Webnu» de las cartas gratis.
2. **Las búsquedas por función convierten mejor que las genéricas.** «Traducir carta» y «alérgenos» llevan directamente a funciones; traducir es de Pro.
3. **Bakarta y NordQR se buscan más que cualquier término genérico.** Las páginas de comparación («alternativa a Bakarta») pueden valer la pena, pero solo con datos de la competencia comprobados y actuales. Pendiente.
4. **El CPC es bajo (0,5–3 €)**, así que Google Ads con estas landings es viable para probar con poco presupuesto.

## Fases

### Fase 1. Prueba de 14 días — hecha (PR #42)
`plans.trial_days` = 14. Las pruebas ya empezadas conservan su fecha.

### Fase 1b. SEO: una intención de búsqueda, una URL

Antes de crear páginas se agruparon las búsquedas por intención, mirando los 10 primeros resultados de Google de cada una. `webnu.es` no posiciona hoy para ninguna búsqueda (DataForSEO), así que no hay tráfico existente que perder. El riesgo es canibalizar entre páginas propias.

**Mapa de búsquedas → URL dueña:**

| Intención | Búsquedas | URL dueña |
|---|---|---|
| Herramienta de carta digital/QR | carta digital restaurante, carta qr, qr restaurante, menú qr, menú digital, carta digital gratis | **Portada `/`**. Título cambiado a «Carta digital QR para restaurantes y bares, gratis». |
| Traducir la carta | traducir carta restaurante | **`/traducir-carta-restaurante`**, la única landing nueva. |
| Carta de alérgenos (informativa) | carta alergenos restaurante | **Blog `gestion-de-alergenos-carta-restaurante`**. Mejorar ese artículo; sin landing. |
| «Carta digital» a secas | carta digital | **Sin página propia.** Google mezcla Correos, cartas de amor y hostelería. |
| Diseño de carta | diseño carta restaurante, plantilla carta | **Descartada.** Intención de imprenta y diseño (Pinterest, Canva). |

**Canibalización del blog (pendiente de aprobación de Walter):** hay grupos de artículos que compiten por la misma búsqueda. Propuesta: quedarse con uno por grupo, fusionar en él lo útil de los demás y redirigir con 301.
- Cambiar precios sin reimprimir: `actualizar-precios-menu-restaurante-sin-reimprimir-guia` y `cambiar-precios-carta-restaurante-sin-reimprimir`.
- Mejor carta digital/QR: `mejor-carta-digital-para-restaurantes-guia-2025`, `mejor-carta-qr-restaurantes-como-elegir` y `mejor-menu-qr-digital-para-restaurante-guia-2025`.
- Crear carta/menú QR: `crear-menu-digital-con-qr-para-restaurante`, `crear-menu-digital-gratis-restaurante`, `carta-digital-con-qr-guia-real-restaurantes` y `como-digitalizar-restaurante-menu-qr-comanda-papel`. También compiten con la portada: el que quede debe ser una guía práctica que enlace a la portada.
- Coctelerías: `carta-digital-coctelerias-menu-qr-ia-sin-app` y `carta-digital-para-coctelerias-digitalizar-carta-fisica-con-ia`.
- Bar de tapas: `menu-digital-bar-tapas` y `menu-qr-para-bar-de-tapas-con-fotos-y-videos`.
- RGPD y carta QR: `carta-qr-rgpd-datos-clientes-obligaciones` y `carta-qr-rgpd-datos-comensal-restaurante`.
- Pago QR: `pago-con-qr-restaurante-seguridad-fraude` y `pago-en-mesa-con-codigo-qr-restaurante`.
- Tripadvisor: `publicidad-para-restaurantes-en-tripadvisor` y `vale-la-pena-tripadvisor-premium-restaurantes`.
- Comandero: 4 artículos sobre comandero y comandas QR.

**Siguientes pasos de SEO:**
- La H1 de la portada («La evolución digital de tu heladería», rotativa) no contiene la búsqueda principal; proponer otra.
- Si hay presupuesto, páginas de comparación con Bakarta (720/mes) y NordQR (390/mes), solo con datos verificados.

### Fase 2. Correos según lo que no han probado
Una tarea diaria revisa a quién está en prueba y le manda **un solo correo**: el de la función Pro más valiosa que todavía no haya usado.
- **Vídeos:** si no ha subido ningún vídeo a un plato, «Tus platos venden más en vídeo».
- **Idiomas:** si no ha activado ninguna traducción, «Tu carta en inglés y francés».
- **Marca:** si sigue con la marca Webnu, «Tu carta con tu marca».
- **Sugerencias del chef:** si no ha usado ninguna, «Destaca el plato del día».
- **PDF:** si no ha descargado la carta en PDF, «Tu carta lista para imprimir».
- **Día 12:** «Te quedan 2 días: esto es lo que perderás», con sus funciones usadas.
- **Al bajar a Free:** «Tu carta sigue activa», con una oferta de vuelta (cupón del núcleo).

Reglas:
- como máximo un correo cada 2 días;
- solo a quien aceptó recibir correos;
- se paran en cuanto la cuenta paga.

### Fase 3. Página de planes nueva
Primero una maqueta para Walter.
- Free, Pro y Plus en columnas, con Pro destacado;
- interruptor mensual/anual: 2 meses gratis al año;
- precio y botón de pago directo;
- en prueba: «Quédate Pro por 9,90 €/mes»;
- sin «Funciones que estás perdiendo» para quien las tiene en prueba;
- sin la línea de ejemplos de precios.

### Fase 4. Avisos dentro del panel
- Contador de días de prueba.
- Aviso «esto es de Pro» al usar vídeos, idiomas, PDF o plantillas Pro, o al superar los límites.

### Fase 5. Medir
Con el embudo del núcleo:
- registros por landing (`utm_campaign`) y posiciones de la portada y de la landing en Search Console;
- uso de cada función Pro durante la prueba;
- apertura y clic de cada correo;
- conversión de prueba a pago.
