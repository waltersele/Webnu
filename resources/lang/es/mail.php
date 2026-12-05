<?php

/*
 * Textos de los emails que Webnu envía a sus clientes (dueños de restaurantes).
 * Mismas claves en es, en, fr, de, it y ca (lo comprueba MailLocaleTest).
 */
return [
    'date_format' => 'd/m/Y',
    'days' => ':count día|:count días',

    'layout' => [
        'questions' => '¿Dudas? Escríbenos a :email.',
        'panel' => 'Entrar al panel',
        'billing' => 'Facturación',
    ],

    'cta' => [
        'go_to_panel' => 'Ir al panel',
        'complete_menu' => 'Completar mi carta',
        'download_qr' => 'Descargar QR',
        'activate_pro' => 'Activar Pro',
        'reactivate_pro' => 'Reactivar Pro',
        'back_to_pro' => 'Volver a Pro',
        'continue_setup' => 'Continuar configuración',
        'publish_menu' => 'Publicar mi carta',
        'import_ai' => 'Importar con IA',
        'configure_languages' => 'Configurar idiomas',
        'add_videos' => 'Añadir vídeos',
        'connect_tv' => 'Conectar TV',
    ],

    'subjects' => [
        'welcome' => 'Bienvenido a Webnu — :days días de Pro gratis',
        'lifecycle_welcome' => 'Bienvenido a Webnu — completa tu carta en 10 minutos',
        'carta_inactive' => 'Tu carta aún no está visible al escanear el QR',
        'carta_published' => '¡Carta lista! Descarga e imprime tu QR',
        'feature_nudge' => 'Una función de Webnu que aún no has usado',
        'onboarding_reminder' => 'Te falta un paso para publicar tu carta',
        'qr_on_table' => 'Pon el QR en mesa o barra para recibir visitas',
        'subscription_started' => 'Suscripción activada — gracias por confiar en Webnu',
        'trial_ending_tomorrow' => 'Tu prueba de Webnu termina mañana',
        'trial_ending_days' => 'Tu prueba de Webnu termina en :days días',
        'trial_expired' => 'Tu prueba terminó — reactiva Pro en un clic',
        'win_back' => '¿Volvemos? Tu carta digital te espera',
        'manual_plan_expiring' => 'Tu plan de cortesía Webnu termina pronto',
        'payment_failed' => 'No hemos podido cobrar tu suscripción de Webnu',
        'payment_succeeded' => 'Recibo de tu suscripción Webnu',
        'subscription_canceled' => 'Tu suscripción de Webnu ha sido cancelada',
        'trial_ending' => 'Tu prueba gratis de Webnu termina pronto',
        'qr_code' => 'Tu QR de Webnu — :company',
        'qr_code_copies' => 'Tu QR de Webnu — :company (:copies por hoja)',
        'table_reservation' => 'Webnu - Reserva de mesa',
    ],

    'welcome' => [
        'title' => 'Bienvenido a Webnu',
        'heading' => 'Hola :name, bienvenido a Webnu',
        'intro' => 'Ya tienes tu cuenta lista. Durante <strong>:days días</strong> disfrutas de <strong>Pro gratis</strong>: plantillas, escaneos IA, vídeos y traducciones según el plan Pro.',
        'next_step' => 'El siguiente paso es completar el onboarding y <strong>publicar tu carta con QR</strong> (unos minutos).',
        'cta' => 'Continuar onboarding',
        'after_trial' => 'Cuando termine la prueba pasarás al plan <strong>Free</strong> automáticamente (tu carta publicada sigue online). Puedes activar Pro o Plus cuando quieras desde Ajustes.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Bienvenido a Webnu',
            'heading' => 'Hola',
            'heading_named' => 'Hola, :name',
            'intro' => 'Tu cuenta en Webnu ya está lista. En unos minutos puedes tener la carta digital publicada y el QR listo para imprimir.',
            'steps' => 'Empieza por el asistente: nombre del negocio, plantilla, idiomas y publicar.',
            'trial' => 'Tienes <strong>:days días de prueba Pro</strong> sin tarjeta. Si necesitas ayuda, responde a este correo.',
        ],
        'carta_inactive' => [
            'title' => 'Carta no visible',
            'heading' => 'Tu carta aún no se ve al escanear',
            'body' => 'Si alguien escanea el QR ahora, la carta no aparece porque todavía no está publicada. Actívala desde el panel o termina el onboarding.',
        ],
        'carta_published' => [
            'title' => 'Carta publicada',
            'heading' => '¡Tu carta está publicada!',
            'visible' => 'Tu carta ya es visible online.',
            'visible_named' => '«:company» ya es visible online.',
            'body' => 'Descarga el QR, imprímelo y colócalo en mesas o barra.',
        ],
        'feature_nudge' => [
            'title' => 'Función recomendada',
            'heading' => 'Una función que te puede ayudar',
            'body' => 'Hay una función de Webnu que aún no has usado y puede mejorar tu carta.',
        ],
        'onboarding_reminder' => [
            'title' => 'Continúa tu carta',
            'heading' => 'Tu carta aún no está terminada',
            'body' => 'Empezaste a configurar Webnu pero te falta algún paso. Retoma donde lo dejaste:step — suelen bastar unos minutos.',
            'step' => ' (paso :step)',
        ],
        'qr_on_table' => [
            'title' => 'Pon el QR en mesa',
            'heading' => 'Aún no hay escaneos de tu carta',
            'body' => 'La carta está publicada, pero sin el QR en mesa o barra tus clientes no la verán. Descarga el PDF, imprímelo y colócalo junto a la carta física.',
        ],
        'subscription_started' => [
            'title' => 'Suscripción activada',
            'heading' => '¡Suscripción activada!',
            'body' => 'Gracias por confiar en Webnu. Ya tienes acceso completo a las funciones de tu plan.',
            'body_plan' => 'Gracias por confiar en Webnu con el plan :plan. Ya tienes acceso completo a las funciones de tu plan.',
        ],
        'trial_ending_soon' => [
            'title' => 'Prueba terminando',
            'heading_tomorrow' => 'Tu prueba termina mañana',
            'heading_days' => 'Tu prueba termina en :days días',
            'body' => 'Al terminar la prueba tu carta sigue publicada y puedes editarla gratis. Con Pro mantienes los vídeos de tus platos, los idiomas extra, la carta en PDF, todas las plantillas, el asistente IA y la carta sin la marca Webnu.',
        ],
        'trial_expired' => [
            'title' => 'Prueba terminada',
            'heading' => 'Tu prueba de Webnu ha terminado',
            'body' => 'Tu cuenta ha pasado al plan gratuito: tu carta sigue publicada y puedes seguir editándola. Los vídeos de tus platos se han ocultado, no borrado. Reactiva Pro para recuperarlos junto con los idiomas extra, la carta en PDF, todas las plantillas y el asistente IA.',
        ],
        'win_back' => [
            'title' => 'Te echamos de menos',
            'heading' => '¿Volvemos a poner tu carta en marcha?',
            'body' => 'Han pasado unos días desde que terminó tu prueba. Reactiva Pro y vuelven a verse tus vídeos, junto con los idiomas extra, todas las plantillas y el asistente IA.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Sube foto o PDF y rellena la carta con IA',
            'body' => 'Fotografía tu carta en papel o sube un PDF: la IA importa platos, precios y alérgenos en minutos.',
        ],
        'locales' => [
            'subject' => 'Menú en el idioma del móvil del cliente',
            'body' => 'Activa idiomas extra y tus clientes verán la carta automáticamente en su idioma.',
        ],
        'videos' => [
            'subject' => 'Platos con vídeo venden más',
            'body' => 'Añade un vídeo o reel a tus platos estrella: el cliente ve el plato antes de pedirlo.',
        ],
        'tvpik' => [
            'subject' => 'Tu carta en la TV del local',
            'body' => 'Con TVPik muestras la carta digital en la pantalla del local y se actualiza sola.',
        ],
        'qr' => [
            'subject' => 'Imprime el QR y colócalo en mesa',
            'body' => 'Tu carta está publicada pero aún no tiene escaneos. Descarga el QR e imprímelo.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Suscripción cancelada',
            'heading' => 'Hola :name, tu suscripción ha sido cancelada',
            'registered' => 'Hemos registrado la cancelación de tu suscripción a Webnu.',
            'access_until' => 'Tu acceso continuará hasta el <strong>:date</strong>, después tu cuenta pasará al plan Free.',
            'already_free' => 'Tu cuenta ya está en el plan Free.',
            'data_kept' => 'Conservamos todos tus datos, cartas y configuración. Puedes reactivar la suscripción cuando quieras.',
            'cta' => 'Reactivar suscripción',
            'feedback' => 'Si la cancelación ha sido por error o nos puedes contar qué echaste en falta, respondiendo a este correo nos llegará.',
        ],
        'manual_plan_expiring' => [
            'title' => 'Tu plan de cortesía termina pronto',
            'heading' => 'Hola :name, tu plan de cortesía está a punto de terminar',
            'ends_in' => 'El plan especial que te asignamos en Webnu termina en <strong>:days</strong>.',
            'ends_on' => 'El plan especial que te asignamos en Webnu termina el <strong>:date</strong>.',
            'ending' => 'El plan especial que te asignamos en Webnu está a punto de terminar.',
            'after' => 'Cuando finalice volverás al plan base de tu cuenta. Si quieres mantener las funciones premium activas, puedes contratar una suscripción ahora.',
            'cta' => 'Contratar suscripción',
            'data_kept' => 'Tu carta, productos y configuración no se pierden. Solo cambian los límites de tu plan.',
        ],
        'payment_failed' => [
            'title' => 'Cobro fallido',
            'heading' => 'Hola :name, no hemos podido cobrar tu suscripción',
            'declined' => 'Acabamos de intentar renovar tu suscripción de Webnu y el banco ha rechazado el pago.',
            'declined_amount' => 'Acabamos de intentar renovar tu suscripción de Webnu por <strong>:amount</strong> y el banco ha rechazado el pago.',
            'update_card' => 'Por favor, revisa o actualiza tu tarjeta para evitar interrupciones en tu carta digital.',
            'cta' => 'Actualizar método de pago',
            'view_invoice' => 'Ver factura',
            'pause' => 'Si en los próximos días no podemos cobrarla, tu suscripción quedará en pausa y volverás temporalmente al plan Free. Tus datos no se pierden.',
        ],
        'payment_succeeded' => [
            'title' => 'Pago recibido',
            'heading' => 'Gracias :name, hemos recibido tu pago',
            'renewed' => 'Tu suscripción a Webnu se ha renovado correctamente:period.',
            'renewed_amount' => 'Tu suscripción a Webnu se ha renovado correctamente por <strong>:amount</strong>:period.',
            'nothing_to_do' => 'No tienes que hacer nada. Tu carta sigue activa y todas las funciones de tu plan continúan disponibles.',
            'download_invoice' => 'Descargar factura',
            'view_invoices' => 'Ver facturas',
        ],
        'trial_ending' => [
            'title' => 'Tu prueba termina pronto',
            'heading' => 'Hola :name, tu prueba gratis termina pronto',
            'ends_in' => 'Tu periodo de prueba en <strong>Webnu</strong> termina en <strong>:days</strong>.',
            'ends_on' => 'Tu periodo de prueba en <strong>Webnu</strong> termina el <strong>:date</strong>.',
            'ending' => 'Tu periodo de prueba en <strong>Webnu</strong> está a punto de terminar.',
            'features' => 'Si quieres seguir usando todas las funciones (vídeos, traducciones, plantillas premium, sugerencias del chef…), activa tu suscripción ahora desde el panel.',
            'cta' => 'Activar suscripción',
            'free' => 'Si no haces nada, tu cuenta seguirá funcionando en el plan <strong>Free</strong> y conservaremos todos tus datos.',
        ],
    ],

    'qr' => [
        'title' => 'Tu QR de Webnu',
        'heading' => 'Tu QR está listo',
        'intro' => 'Aquí tienes el código QR de <strong>:company</strong> en PDF, adjunto a este correo.',
        'copies' => 'Incluye <strong>:copies copias por hoja</strong>, listas para imprimir.',
        'single' => 'Listo para imprimir en una hoja A4.',
        'public_menu' => 'Tu carta pública',
        'tips' => 'Consejos rápidos:',
        'tip_print' => 'Imprime el QR en papel mate y plastifícalo para tus mesas.',
        'tip_share' => 'Comparte el enlace en tus redes sociales y en Google Maps.',
        'tip_panel' => 'Puedes generar más copias o cambiar el diseño desde el panel de Webnu.',
        'footer' => 'Recibes este correo porque solicitaste el envío del QR desde tu panel de Webnu.',
    ],

    'reservation' => [
        'heading' => 'Reserva de mesa recibida desde webnu.es',
        'date' => 'Fecha',
        'name' => 'Nombre',
        'phone' => 'Teléfono',
        'email' => 'Email',
        'party_size' => 'Personas',
        'notes' => 'Notas',
        'marketing_opt_out' => 'No quiere recibir emails con novedades u ofertas.',
    ],

    'reset' => [
        'subject' => 'Notificación de cambio de contraseña',
        'greeting' => '¡Hola!',
        'intro' => 'Recibes este correo porque hemos recibido una solicitud para restablecer la contraseña de tu cuenta.',
        'action' => 'Restablecer contraseña',
        'expire' => 'Este enlace para restablecer la contraseña caducará en :count minutos.',
        'no_action' => 'Si no has solicitado restablecer la contraseña, no tienes que hacer nada.',
    ],

    'notification' => [
        'salutation' => 'Saludos',
        'subcopy' => 'Si tienes problemas para hacer clic en el botón «:actionText», copia y pega la siguiente URL en tu navegador:',
        'rights' => 'Todos los derechos reservados.',
    ],
];
