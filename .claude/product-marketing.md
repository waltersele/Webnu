# Contexto de marketing de producto — Webnu

**Versión del documento:** v1
**Ubicación:** `.claude/product-marketing.md` (`.agents/` está en el .gitignore de Webnu; las skills leen también esta ruta)
**Última actualización:** 2026-12-01

> Hecho a partir del repositorio (textos de la web, `config/plans.php`, `docs/PLAN-CONVERSION.md`), de los datos de DataForSEO de noviembre de 2026 y de las respuestas de Walter.
> Lo marcado **PENDIENTE** todavía no se sabe. No se usa como hecho hasta confirmarlo.

## Producto

**En una línea:** carta digital con QR para bares y restaurantes, gratis para empezar, que se monta sola a partir de una foto o un PDF de la carta.

**Qué hace:**
- El hostelero sube una foto o un PDF de su carta y la IA la convierte en una carta digital con secciones, platos, precios y alérgenos.
- Los clientes la abren escaneando un QR.
- Los cambios (un precio, un plato agotado) se ven al momento, sin reimprimir.
- Con Pro añade vídeos en los platos, traducción automática, PDF para imprimir y quita la marca Webnu.
- Con Plus, además, la carta sale en la TV del local (TVPik).

**Categoría (cómo se busca):** «carta digital», «carta QR», «menú digital», «carta digital restaurante». Para la herramienta gratuita: «carta de alérgenos» y «tabla de alérgenos».

**Tipo:** SaaS B2B por suscripción mensual, de autoservicio (freemium con prueba de Pro).

**Modelo de negocio y precios** (según el código, `config/plans.php`):

| Plan | Precio | Qué incluye |
|---|---|---|
| Free | 0 € | 1 carta, 1 menú, platos ilimitados, fotos, 14 alérgenos, QR, 1 escaneo con IA (para siempre), marca «Hecho con Webnu». |
| Pro | 9,90 €/mes | Hasta 5 cartas y 5 menús, 5 escaneos IA al mes, vídeos (reels), sugerencias del chef, 2 idiomas automáticos, PDF imprimible, sin marca Webnu, soporte por WhatsApp. |
| Plus | 19,90 €/mes | Todo sin límites (cartas, escaneos, idiomas), TVPik con 1 pantalla incluida y plantillas TV premium, soporte prioritario. |
| Franquicias | A medida | Solo por contacto. |

- **Prueba:** 14 días de Pro gratis al registrarse, sin tarjeta. Al acabar baja a Free sin bloquear la cuenta.
- **IVA:** los precios son **sin IVA**: 9,90 € + IVA y 19,90 € + IVA (confirmado por Walter).
- **Plan anual:** **PENDIENTE.** No existe hoy; está propuesto en el plan de conversión (fase 3: dos meses gratis).

## Público objetivo

**Negocios:** hostelería independiente en España: bares, restaurantes, cafeterías, coctelerías, bares de tapas, heladerías. Uno o pocos locales. También pequeños grupos (Pro permite 5 cartas; Plus, sin límite).

**Quién decide:** el dueño o encargado del local, que a menudo también trabaja en sala o cocina. Compra solo, sin comité. Paga con tarjeta.

**Uso principal:** tener la carta en el móvil del cliente mediante un QR y poder cambiarla sin reimprimir.

**Trabajos que contrata (JTBD):**
- «Quiero cambiar precios y platos sin pagar a la imprenta cada vez.»
- «Tengo que informar de los alérgenos y no quiero problemas con una inspección o un cliente alérgico.»
- «Me vienen turistas y quiero que entiendan la carta sin que yo traduzca nada.»
- «Quiero que la carta venda más: fotos y vídeo de los platos.»

**Situaciones concretas:**
- El local abre o cambia de carta (temporada, subida de precios).
- Zona turística, con clientes extranjeros.
- Se agota un plato a mitad del servicio.
- Necesita una tabla o cartel de alérgenos (enlaza con la herramienta gratuita `/carta-alergenos`).
- Quiere la carta o el menú del día en la TV del local (Plus).

## Personas

Compra B2B de una sola persona: el dueño o encargado decide, usa y paga. No hay comité de compra.

| Persona | Le importa | Su problema | Lo que le prometemos |
|---|---|---|---|
| Dueño o encargado de bar o restaurante | Tiempo, dinero y no complicarse en mitad del servicio | No tiene tiempo ni ganas de aprender herramientas; vive del turno, no del ordenador | Carta montada en minutos a partir de una foto, y cambios desde el móvil al momento |

## Problemas

**Problema principal:** la carta en papel está siempre desactualizada. Cambiar un precio o un plato cuesta dinero y tiempo de imprenta, y las cartas QR que existen dan trabajo: hay que escribirlas a mano.

**Por qué las alternativas se quedan cortas:**
- **Carta en papel:** reimprimir cuesta dinero; no tiene fotos, vídeo ni idiomas.
- **PDF con QR:** se ve mal en el móvil, hay que rehacerlo en cada cambio y no muestra los alérgenos con claridad.
- **Otras cartas digitales:** obligan a meter plato a plato. **PENDIENTE:** comprobar qué competidores tienen escaneo con IA.

**Qué le cuesta:**
- Imprenta en cada cambio.
- Tiempo de explicar la carta y los alérgenos en mesa.
- Ventas perdidas por platos sin foto.
- Clientes extranjeros que no entienden la carta.

**Tensión emocional:**
- Miedo a una inspección o a un problema con un cliente alérgico.
- Agobio de «otra cosa más que aprender».
- Desconfianza hacia herramientas que luego cobran.

## Competencia

**Directos** (misma solución: carta digital QR para hostelería):
- **Bakarta:** 720 búsquedas de marca al mes en España.
- **NordQR:** 390 al mes.
- **CartaQR:** 30 al mes.
- **En Google para «carta digital restaurante»:** tucartadigital.com, menuforma.com, mibaronline.com, micartaonline.com, cartaderestaurante.es, aunte.es y hosteltpv.es; en imágenes, también caarta.es.
- **PENDIENTE:** sus precios, funciones (escaneo IA, vídeo, TV, idiomas) y puntos débiles, comprobados en sus webs actuales.

**Secundarios** (otra solución, mismo problema):
- **TPV con módulo de carta QR** (por ejemplo, hosteltpv.es): solo si ya tienes su TPV.
- **Generadores de QR genéricos que apuntan a un PDF:** no se actualizan solos.

**Indirectos** (otro enfoque):
- **Carta impresa e imprenta:** cada cambio es una reimpresión.
- **Pizarra:** no da alérgenos por escrito ni idiomas.
- **Plantillas de Canva** para la carta en papel.

## Diferenciación

**Diferencias clave** (lo que el producto hace hoy):
- **Escaneo con IA:** de una foto o un PDF a una carta ordenada, con secciones, platos, precios y alérgenos.
- **Gratis de verdad para empezar:** platos ilimitados en Free.
- **Vídeo (reels) en cada plato** (Pro).
- **La misma carta en el móvil y en la TV del local** (Plus, TVPik).
- **Traducción automática** según el idioma del móvil del cliente (Pro: 2 idiomas; Plus: sin límite).
- **«Tu carta en 1 minuto»:** se monta sola a partir de la ficha de Google del local (pendiente de activar con credenciales de DataForSEO).
- **Herramientas gratuitas para hostelería:** generador de carta y tabla de alérgenos.

**Cómo lo hacemos distinto:** el hostelero no escribe la carta, la sube; nosotros la montamos.

**Por qué es mejor:** pasa de no tener carta digital a tenerla funcionando en minutos, sin coste y sin aprender nada.

**Por qué nos eligen:** **PENDIENTE.** Hay 2 clientes de pago; hay que preguntarles por qué pagaron.

## Objeciones

| Objeción | Respuesta |
|---|---|
| «No tengo tiempo de montar la carta.» | La subes en foto y la IA la monta. O la montamos desde tu ficha de Google. |
| «¿Y si luego me cobráis?» | Free es gratis para siempre, sin tarjeta. La prueba de Pro baja sola a Free sin cobrar. |
| «Mis clientes prefieren la carta en papel.» | Hipótesis, sin datos: imprimirla en PDF (Pro) o tener la tabla de alérgenos impresa gratis. |

Las objeciones de esta tabla son **hipótesis**: no hay objeciones reales recogidas (Walter: «no me dicen nada»). Hay que conseguirlas preguntando a quien se registra y no paga (encuesta al bajar a Free o pregunta en el correo del día 12).

**Quién no encaja (anti-persona):**
- Cadenas grandes con TPV integrado y departamento de IT.
- Restaurantes de lujo que no quieren QR en mesa.
- Negocios fuera de España, si no se cuida el idioma del producto.
- **PENDIENTE:** confirmar.

## Fuerzas de cambio

- **Empuje (push):** gasto de imprenta, cartas desactualizadas, preguntas sobre alérgenos, turistas que no entienden la carta.
- **Atracción (pull):** carta lista desde una foto, gratis, con vídeo y en la TV.
- **Hábito:** «siempre lo hemos hecho en papel»; el PDF con QR que ya tienen «funciona».
- **Ansiedad:** «¿y si deja de funcionar en pleno servicio?», «¿me van a cobrar?», «no sé de tecnología».

## Lenguaje del cliente

**Cómo buscan el problema** (Google España, datos reales de DataForSEO):
- «carta digital» (480/mes, intención mixta), «carta digital restaurante» (210), «carta qr» (170), «qr restaurante» (170), «menu digital» (110), «carta digital gratis» (70).
- «tabla de alérgenos» (590), «carta de alérgenos» (480), «cartel de alérgenos» (260), «carta alérgenos pdf» (90).
- «traducir carta restaurante» (90).

**Cómo nos describen:** **PENDIENTE.** No hay frases reales de clientes. Los testimonios de la web (ver «Pruebas») no están verificados y no se usan aquí.

**Palabras que usar:** carta, carta digital, QR, alérgenos, hostelero, local, sala, turno, servicio, plato, precio, «sin reimprimir», «gratis», «sin tarjeta», «desde el móvil».

**Palabras que evitar:**
- «SaaS», «plataforma», «solución», «experiencia cinematográfica»: jerga que no usa un hostelero.
- «Ilimitado» al hablar de Pro: no es cierto (ver «Aprendizajes»).

**Glosario:**

| Término | Significado |
|---|---|
| Carta | Lo que ve el cliente: secciones y platos. |
| Menú | Una de las cartas del local (la del día, la de copas…). Free incluye 1. |
| Escaneo IA | Convertir una foto o un PDF de la carta en carta digital. |
| Reels | Vídeo corto en un plato (Pro). |
| TVPik | La carta en la TV del local (Plus). |
| Pre-alta | Carta montada por Webnu que el hostelero se queda con un enlace. |

## Voz de marca

Sacada de los textos actuales de la web. **PENDIENTE:** Walter confirma o corrige.

| Atributo | Significa | No significa | Frase real de la web |
|---|---|---|---|
| Cercana y de tú | Hablar como un compañero del sector | Coleguismo ni chistes | «Todo pensado para quien vive del turno, no del ordenador.» |
| Práctica | Beneficio concreto y en qué momento del servicio | Jerga técnica | «Actualiza precios o marca platos agotados desde el móvil. El QR refleja el cambio al momento.» |
| Tranquilizadora | Quitar miedos (alérgenos, coste) | Prometer lo que no se puede demostrar | «14 alérgenos por plato con iconografía oficial. Menos dudas en mesa, más tranquilidad.» |

**Tono según el contexto:**
- **Soporte:** directo y resolutivo, por WhatsApp en Pro.
- **Lanzamientos:** qué gana el local, en una frase.
- **Errores:** sin culpa, con el siguiente paso.
- **Ventas:** gratis primero; Pro como siguiente paso natural.
- **Redes:** **PENDIENTE.**

**Términos propios:** «Tu carta en 1 minuto», «Hecho con Webnu».

**Nunca usar (y por qué):**
- Cifras o resultados sin fuente (ver «Pruebas»).
- «Ilimitado» para Pro.

## Pruebas (proof points)

**Métricas:** ninguna demostrable todavía. Las cifras de la web **no son reales** (confirmado por Walter) y **hay que quitarlas**:
- «+500 hosteleros confían en Webnu.es» y «542+ restaurantes activos»;
- «12k escaneos al mes» y «8 min de alta media»;
- «+18% de ticket medio».

**No se pueden usar en ningún texto, anuncio ni correo.**

**Clientes:** 2 de pago y 1 Free (diciembre de 2026). Primera fuente de pruebas reales: preguntarles qué les hizo pagar y pedirles permiso para un testimonio.

**Testimonios:** los tres de la web son **inventados** (Marc R. de GastroBarna, Laura M. de Grupo Marea, Andrés S. de Terraza Azul) y **hay que quitarlos**. Hoy no hay testimonios reales.

**Temas de valor:**

| Tema | Prueba |
|---|---|
| Carta lista sin escribirla | Escaneo IA (funciona en producción) |
| Gratis de verdad | Plan Free sin límite de platos ni tiempo (`config/plans.php`) |
| Alérgenos en regla | 14 alérgenos por plato, tabla de alérgenos en PDF gratis |
| Vende más con vídeo | **PENDIENTE:** sin datos propios |

## Objetivos

**Objetivo de negocio:** conseguir los primeros clientes de pago. Meta de Walter: **5 esta semana y 20 la siguiente**, solo con captación digital (sin visitas ni contacto en frío).

**Acción de conversión:**
1. Registro gratis (o «quedarse» una carta montada: pre-alta, generador de alérgenos o «Tu carta en 1 minuto»).
2. Paso a Pro (9,90 €/mes) durante o al final de la prueba de 14 días.

**Métricas actuales (diciembre de 2026):**
- 2 clientes de pago y 1 usuario Free;
- **PENDIENTE:** registros al mes y conversión de prueba a pago. Con tan pocos usuarios, cada registro cuenta: medir caso a caso.

## Anuncios de pago

Todavía no hay campañas.

- **Presupuesto:** **3 €/día** (unos 90 €/mes), confirmado por Walter.
- **CPA objetivo:** **PENDIENTE.** Referencia: un cliente Pro paga 9,90 €/mes + IVA, unos 119 €/año si se queda. Con 3 €/día y CPC de 0,5–3 € salen entre 1 y 6 clics al día; para conseguir clientes, la conversión de clic a pago tiene que ser alta. Mejor apuntar a búsquedas baratas y muy concretas (alérgenos) que a «carta digital».
- **Suelo:** **PENDIENTE.** Tras 30 días (unos 90 €), si no hay ningún registro que llegue a pago, revisar antes de seguir.
- **Conversiones que cuentan:** registro (señal intermedia) y pago a Pro (la que importa).
- **Debilidades de medición conocidas:** **PENDIENTE.** No hay conversión de pago conectada a Google Ads.
- **CPC de referencia** (DataForSEO): 0,5–3 € en «carta digital/qr»; 0,02–0,45 € en alérgenos; 3,21 € en «traducir carta restaurante».
- **Lo que puede hacer el agente:** leer, comparar, avisar, redactar y recomendar.
- **Lo que no puede hacer sin permiso:** cambiar presupuestos o pujas, pausar o lanzar campañas, tocar el seguimiento o publicar anuncios.

## Aprendizajes

*Decisiones y lecciones probadas. Las más nuevas primero.*

| Fecha | Aprendizaje | Evidencia | Aplica a | Estado |
|---|---|---|---|---|
| 2026-12-01 | Las cifras («+500 hosteleros», «542+ restaurantes», «12k escaneos», «+18% ticket», «8 min») y los 3 testimonios de la web no son reales: quitarlos y no usar nunca cifras ni testimonios sin fuente. | Confirmado por Walter | copywriting, ads, emails, web | active |
| 2026-12-01 | La web promete «escaneo ilimitado» e «inglés, francés, alemán e italiano» en Pro, pero Pro tiene 5 escaneos al mes y 2 idiomas. No prometer «ilimitado» ni 4 idiomas en Pro. | `config/plans.php` frente a `resources/lang/es/landing.php` | copywriting, ads, landings | active |
| 2026-12-01 | Solo captación digital: nada de visitas comerciales ni correos o llamadas en frío (LSSI art. 21). Las muestras de carta solo se dan a quien las pide. | Decisión de Walter | todas | active |
| 2026-12-01 | Prueba de Pro de 14 días, sin tarjeta, que baja a Free sin bloquear. | Decisión de Walter (PR #42) | pricing, emails, paywalls | active |
| 2026-12-01 | El PDF del generador de alérgenos es gratis y lleva la marca Webnu: es un imán de registros. | Decisión de Walter | free-tools, lead-magnets | active |
| 2026-12-01 | SEO: una intención de búsqueda, una URL. Portada para «carta digital/QR»; `/traducir-carta-restaurante`; `/carta-alergenos` para alérgenos; sin landings por tipo de negocio (0–10 búsquedas al mes). | DataForSEO, nov. 2026 | SEO, landings | active |
| 2026-12-01 | El mercado de búsqueda es pequeño: unas 2.000 búsquedas al mes de carta digital/QR, más unas 1.500 de alérgenos. El SEO da un goteo de registros, no los primeros clientes de esta semana. | DataForSEO, nov. 2026 | marketing-plan, ads | active |

## Historial de cambios

*Los más nuevos primero.*

- v1 (2026-12-01) — Contexto inicial a partir del repositorio, de DataForSEO y de las respuestas de Walter: cifras y testimonios de la web falsos (a quitar), 2 clientes de pago y 1 Free, precios + IVA, sin objeciones recogidas y Ads con 3 €/día.
