<?php

// Etiquetas de las claves propias de Webnu en /panel/ajustes (se suman a las del núcleo).
return [
    'fields' => [
        'stripe_publishable' => 'Stripe: clave publicable (pk_…)',
        'stripe_secret' => 'Stripe: clave secreta (sk_…)',
        'stripe_webhook_secret' => 'Stripe: secreto del webhook (whsec_…)',
        'tvpik_api_url' => 'TVPik: URL de la API',
        'tvpik_web_url' => 'TVPik: URL web',
        'tvpik_app_key' => 'TVPik: app key',
        'tvpik_stub_screens' => 'TVPik: modo simulado (stub)',
        'signage_app_key' => 'Cartelería: app key',
        'signage_only_enabled' => 'Cartelería: solo negocios publicados',
        'pre_alta_ingest_key' => 'Pre-alta: clave de ingesta',
        'content_connector_secret' => 'Content connector: secreto',
        'measurement_enabled' => 'Medición propia activa',
        'measurement_plausible_upstream_url' => 'Plausible: URL upstream (proxy)',
    ],
];
