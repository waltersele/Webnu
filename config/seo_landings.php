<?php

/*
| Landings por búsqueda (SEO y anuncios). Una entrada = una página en /{slug}.
| Volúmenes de búsqueda mensuales en Google España (DataForSEO, nov. 2026), para priorizar:
|   carta digital 480 · carta digital restaurante 210 · carta qr 170 · qr restaurante 170 ·
|   diseño carta restaurante 170 · menu digital 110 · carta alergenos restaurante 110 ·
|   traducir carta restaurante 90 · menu qr 90 · codigo qr carta restaurante 70 ·
|   plantilla carta restaurante 70 · carta digital gratis 70.
| Regla anti-canibalización: una intención de búsqueda = una sola URL. Solo se crea landing
| para intenciones que no cubre ya la portada ni un artículo del blog (ver docs/PLAN-CONVERSION.md):
|   - portada (/): carta digital restaurante, carta qr, qr restaurante, menú qr, menú digital;
|   - /carta-alergenos (AllergenMenuController, herramienta): carta/tabla/plantilla de alérgenos;
|   - blog gestion-de-alergenos-carta-restaurante: normativa de alérgenos (intención informativa);
|   - /traducir-carta-restaurante: traducir la carta (intención de función, sin otra URL).
| Los slugs están reservados en CompanySlugService::RESERVED (ninguna carta puede usarlos).
| Solo prometer lo que Webnu hace hoy: Free (1 carta, 1 menú, platos ilimitados, fotos,
| alérgenos, QR, 1 escaneo con IA), Pro 9,90 €/mes (vídeos, 2 idiomas automáticos, PDF,
| sin marca Webnu, 5 cartas), Plus 19,90 €/mes (todo + pantalla TV).
*/

return [

    'traducir-carta-restaurante' => [
        'title' => 'Traducir la carta del restaurante a otros idiomas automáticamente | Webnu',
        'description' => 'Traduce la carta de tu restaurante al inglés, francés, alemán y más de forma automática. Tus clientes extranjeros la ven en su idioma escaneando el QR.',
        'eyebrow' => 'Carta en varios idiomas',
        'h1' => 'Tu carta traducida para los turistas, sin pagar traductor',
        'lead' => 'Webnu traduce automáticamente tu carta y el cliente la ve en su idioma al escanear el QR. Si cambias un plato, la traducción se actualiza contigo.',
        'benefits' => [
            ['icon' => 'translate', 'title' => 'Traducción automática', 'text' => 'Inglés, francés, alemán, italiano, portugués, catalán y ruso, entre otros.'],
            ['icon' => 'language', 'title' => 'El cliente elige su idioma', 'text' => 'Cambia de idioma desde la propia carta, en su móvil.'],
            ['icon' => 'edit', 'title' => 'Revisa lo que quieras', 'text' => 'Puedes corregir cualquier nombre o descripción traducida.'],
            ['icon' => 'health_and_safety', 'title' => 'Alérgenos en todos los idiomas', 'text' => 'Los iconos de alérgenos se entienden en cualquier idioma.'],
        ],
        'steps' => [
            'Crea tu carta en español (gratis).',
            'Activa los idiomas que quieras con Pro (14 días gratis al registrarte).',
            'Tus clientes eligen idioma al escanear el QR.',
        ],
        'faq' => [
            ['q' => '¿La traducción es automática?', 'a' => 'Sí. Webnu traduce los platos, descripciones y categorías automáticamente, y puedes revisarlos y corregirlos.'],
            ['q' => '¿En qué plan está la traducción?', 'a' => 'En Pro (9,90 €/mes), con 2 idiomas además del tuyo, y en Plus, sin límite de idiomas. Al registrarte tienes 14 días de Pro gratis para probarla.'],
            ['q' => '¿Qué idiomas hay?', 'a' => 'Entre otros, inglés, francés, alemán, italiano, portugués, catalán y ruso.'],
        ],
        // Enlaces internos: refuerzan la URL dueña de cada intención (portada y blog).
        'links' => [
            ['url' => '/', 'label' => 'Carta digital QR para restaurantes'],
            ['url' => '/carta-alergenos', 'label' => 'Carta de alérgenos gratis'],
            ['url' => '/es/blog/gestion-de-alergenos-carta-restaurante', 'label' => 'Alérgenos en la carta del restaurante'],
        ],
    ],

];
