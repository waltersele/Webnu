<?php

// Página del asistente de IA (/asistente-ia) y guía de conexión (también en el panel).
return [
    'meta' => [
        'title' => 'IA para restaurantes: cambia tu carta digital hablando con Claude o ChatGPT | Webnu',
        'description' => 'Conecta tu carta digital de Webnu con Claude, ChatGPT o Gemini y pídele los cambios en tus palabras: precios, platos, alérgenos o una carta nueva. Tú apruebas cada cambio.',
        'breadcrumb' => 'Asistente de IA',
    ],
    'nav_cta' => 'Crear mi carta gratis',
    'switch_label' => 'Idioma',

    'hero' => [
        'title' => 'IA para tu restaurante: cambia la carta hablando con tu asistente',
        'lead' => 'Conecta Webnu con Claude, ChatGPT o Gemini y pídele los cambios como se los pedirías a tu equipo. La IA prepara el cambio en tu carta digital y tú lo apruebas con un clic.',
        'cta' => 'Crear mi carta gratis',
        'secondary' => 'Ver cómo se conecta',
        'note' => 'Empiezas gratis. El asistente de IA está incluido en Pro y Plus.',
        'works_with' => 'Funciona con',
    ],

    // Carta de ejemplo (datos de demostración, no de un cliente real).
    'demo' => [
        'label' => 'Carta de ejemplo',
        'venue' => 'Bar La Plaza',
        'you' => 'Tú',
        'assistant' => 'Tu IA',
        'reading' => 'Leyendo tu carta…',
        'pending' => 'Pendiente de aprobar',
        'approved' => 'Aceptado',
        'accept' => 'Aceptar',
        'new' => 'Nuevo',
        'sections' => [
            'coffee' => 'Cafés',
            'starters' => 'Entrantes',
            'desserts' => 'Postres caseros',
        ],
        'items' => [
            'espresso' => 'Café solo',
            'cortado' => 'Cortado',
            'latte' => 'Café con leche',
            'bravas' => 'Patatas bravas',
            'croquetas' => 'Croquetas de jamón',
            'cheesecake' => 'Tarta de queso',
            'flan' => 'Flan casero',
        ],
        'step_labels' => ['Precios', 'Plato nuevo', 'Sección nueva'],
        'allergens' => 'Gluten · Huevo · Lácteos',
        'steps' => [
            ['ask' => 'Sube 50 céntimos todos los cafés.', 'reply' => 'He preparado 3 cambios de precio en Cafés. ¿Los apruebas?'],
            ['ask' => 'Añade croquetas de jamón a Entrantes, 8,50 €, con gluten, huevo y lácteos.', 'reply' => 'Plato nuevo listo, con sus alérgenos. Falta tu visto bueno.'],
            ['ask' => 'Crea una sección de postres con tarta de queso y flan.', 'reply' => 'Sección «Postres caseros» con 2 platos, lista para aprobar.'],
        ],
    ],

    'story' => [
        'title' => 'Tú lo dices. La IA lo prepara. Tú lo apruebas.',
        'lead' => 'Así se ve cada petición en tu carta. Baja despacio.',
        'caption' => 'Nada se publica hasta que lo apruebas: en tu panel o, si lo activas, diciendo «sí» en el chat.',
    ],

    'how' => [
        'title' => 'Cómo funciona',
        'items' => [
            ['t' => 'Conecta tu IA', 'd' => 'Pegas la dirección de Webnu en Claude, ChatGPT o Gemini, entras con tu cuenta y autorizas. Un par de minutos, sin instalar nada.'],
            ['t' => 'Pide en tus palabras', 'd' => 'Escribe o dicta lo que quieres cambiar. La IA lee tu carta y prepara el cambio exacto: precios, platos, alérgenos, secciones o una carta nueva.'],
            ['t' => 'Tú lo apruebas', 'd' => 'Cada cambio te espera en Propuestas, en tu panel. Si lo prefieres, activa aceptar desde el chat y basta con decirle «sí». Tu carta y tu QR se actualizan al momento.'],
        ],
    ],

    'examples' => [
        'title' => 'Cosas que le puedes pedir',
        'items' => [
            'Sube 50 céntimos todos los cafés.',
            'Añade croquetas de jamón a Entrantes por 8,50 €, con gluten, huevo y lácteos.',
            'Crea una sección «Postres caseros» con tarta de queso y flan.',
            'Prepárame la carta de Navidad con estos platos: …',
            '¿Qué platos no tienen descripción?',
            'Pon el menú del día a 14,50 €.',
        ],
    ],

    'connect' => [
        'title' => 'Conecta tu IA en dos minutos',
        'lead' => 'Necesitas una cuenta de Webnu con plan Pro o Plus y una cuenta en tu asistente.',
    ],

    'trust' => [
        'title' => 'Tu carta, siempre bajo tu control',
        'items' => [
            ['t' => 'Nada sin tu sí', 'd' => 'La IA no cambia nada por su cuenta. Tú eliges: aceptar cada cambio en tu panel o decirle «sí» en el chat.'],
            ['t' => 'Solo tus cartas', 'd' => 'Ve las cartas de tu cuenta y nada más. Ni tu contraseña ni tus datos de pago.'],
            ['t' => 'Desconecta cuando quieras', 'd' => 'Quitas el acceso desde los ajustes de tu asistente, en un clic.'],
        ],
    ],

    'faq' => [
        'title' => 'Preguntas frecuentes',
        'items' => [
            ['q' => '¿La IA puede cambiar mi carta sin que yo lo sepa?', 'a' => 'No. Por defecto, la IA solo crea propuestas que aceptas en tu panel. Si activas aceptar desde el chat, te enseña cada cambio y solo lo aplica cuando le dices que sí.'],
            ['q' => '¿Qué plan necesito?', 'a' => 'El asistente está incluido en los planes Pro y Plus de Webnu. Además necesitas una cuenta en el asistente que uses (Claude, ChatGPT o Gemini), con su propio plan.'],
            ['q' => '¿Qué datos ve la IA?', 'a' => 'Solo las cartas de tu cuenta: secciones, platos, precios y alérgenos. No ve tu contraseña ni tus datos de pago, y puedes desconectarla cuando quieras desde el propio asistente.'],
            ['q' => '¿Funciona con Gemini?', 'a' => 'Google solo permite por ahora conectar servidores propios en la web de Gemini para cuentas personales en Estados Unidos. Desde España puedes usar Claude o ChatGPT.'],
            ['q' => '¿Tengo que instalar algo?', 'a' => 'No. Pegas una dirección en tu asistente, inicias sesión en Webnu y autorizas. Tarda un par de minutos.'],
            ['q' => '¿Qué es MCP?', 'a' => 'Es el protocolo abierto que usan Claude, ChatGPT y Gemini para conectarse con otras aplicaciones. Webnu tiene su propio servidor MCP, así que tu asistente puede leer tu carta y proponerte cambios.'],
        ],
    ],

    'final' => [
        'title' => 'Tu carta digital, lista hoy. Tu IA, cuando quieras.',
        'lead' => 'Haz una foto a tu carta y la tienes digital, con alérgenos, fotos y código QR. Empieza gratis; el asistente de IA está en Pro y Plus.',
        'cta' => 'Crear mi carta gratis',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Política de privacidad',
        'terms' => 'Términos y condiciones',
        'cookies' => 'Gestionar cookies',
    ],

    'guide' => [
        'url_label' => 'Dirección del conector de Webnu',
        'copy' => 'Copiar',
        'copied' => '¡Copiado!',
        'official_help' => 'Ayuda oficial',
        'menus_note' => 'Los nombres de los menús son los de cada asistente a diciembre de 2026 y pueden cambiar. Si algo no coincide, escríbenos y te ayudamos.',
        'claude' => [
            'title' => 'Claude (claude.ai, escritorio o móvil)',
            'steps' => [
                'Entra en <strong>claude.ai</strong> y abre <strong>Personalizar → Conectores</strong>.',
                'Pulsa <strong>+</strong> y elige <strong>Añadir conector personalizado</strong>.',
                'Nombre: <strong>Webnu</strong>. URL: pega la dirección de arriba. Pulsa <strong>Añadir</strong>.',
                'Pulsa <strong>Conectar</strong>: se abre Webnu, inicias sesión con tu cuenta y pulsas <strong>Autorizar</strong>.',
                'En una conversación, abre el menú <strong>+</strong> → <strong>Conectores</strong> y comprueba que Webnu está activado. Ya puedes pedirle cosas.',
            ],
            'note' => 'Funciona en todos los planes de Claude (en el gratuito, un conector personalizado). En planes Team o Enterprise lo añade el administrador de la organización.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'En <strong>chatgpt.com</strong>, abre <strong>Configuración → Aplicaciones</strong> (en algunas cuentas, «Apps y conectores») → <strong>Configuración avanzada</strong> y activa el <strong>Modo desarrollador</strong>.',
                'Vuelve a Aplicaciones y pulsa <strong>Crear</strong>.',
                'Nombre: <strong>Webnu</strong>. URL del servidor MCP: pega la dirección de arriba. Autenticación: <strong>OAuth</strong>. Acepta el aviso y pulsa <strong>Crear</strong>.',
                'Se abre Webnu: inicias sesión y pulsas <strong>Autorizar</strong>.',
                'En una conversación, elige Webnu en el menú <strong>+</strong>. ChatGPT te pedirá confirmación antes de cada acción que cree un borrador.',
            ],
            'note' => 'El modo desarrollador depende de tu plan de ChatGPT: OpenAI lo indica para Business, Enterprise y Edu, y en otros planes de pago puede aparecer como beta. Si no ves la opción, tu plan aún no la tiene.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Aviso:</strong> hoy Google solo permite conectar servidores propios en la web de Gemini, para cuentas personales, en Estados Unidos y en inglés. Desde España todavía no aparece la opción. En cuanto Google la abra aquí, estos son los pasos.',
            'steps' => [
                'En <strong>gemini.google.com</strong> (en el ordenador), abre <strong>Ajustes → Apps</strong>.',
                'Añade una app personalizada (servidor MCP) con el nombre <strong>Webnu</strong> y pega la dirección de arriba.',
                'Inicia sesión en Webnu cuando te lo pida y pulsa <strong>Autorizar</strong>.',
            ],
            'note' => 'Mientras tanto, puedes usar Claude o ChatGPT con tu misma cuenta de Webnu.',
        ],
    ],
];
