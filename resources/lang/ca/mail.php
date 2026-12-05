<?php

/*
 * Textos dels correus que Webnu envia als seus clients (propietaris de restaurants).
 * Mateixes claus en es, en, fr, de, it i ca (ho comprova MailLocaleTest).
 */
return [
    'date_format' => 'd/m/Y',
    'days' => ':count dia|:count dies',

    'layout' => [
        'questions' => 'Dubtes? Escriu-nos a :email.',
        'panel' => 'Entrar al panell',
        'billing' => 'Facturació',
    ],

    'cta' => [
        'go_to_panel' => 'Anar al panell',
        'complete_menu' => 'Completar la meva carta',
        'download_qr' => 'Descarregar QR',
        'activate_pro' => 'Activar Pro',
        'reactivate_pro' => 'Reactivar Pro',
        'back_to_pro' => 'Tornar a Pro',
        'continue_setup' => 'Continuar la configuració',
        'publish_menu' => 'Publicar la meva carta',
        'import_ai' => 'Importar amb IA',
        'configure_languages' => 'Configurar idiomes',
        'add_videos' => 'Afegir vídeos',
        'connect_tv' => 'Connectar TV',
    ],

    'subjects' => [
        'welcome' => 'Benvingut a Webnu — :days dies de Pro gratis',
        'lifecycle_welcome' => 'Benvingut a Webnu — completa la teva carta en 10 minuts',
        'carta_inactive' => 'La teva carta encara no és visible en escanejar el QR',
        'carta_published' => 'Carta llesta! Descarrega i imprimeix el teu QR',
        'feature_nudge' => 'Una funció de Webnu que encara no has fet servir',
        'onboarding_reminder' => 'Et falta un pas per publicar la teva carta',
        'qr_on_table' => 'Posa el QR a la taula o a la barra per rebre visites',
        'subscription_started' => 'Subscripció activada — gràcies per confiar en Webnu',
        'trial_ending_tomorrow' => 'La teva prova de Webnu acaba demà',
        'trial_ending_days' => 'La teva prova de Webnu acaba d’aquí a :days dies',
        'trial_expired' => 'La teva prova ha acabat — reactiva Pro amb un clic',
        'win_back' => 'Hi tornem? La teva carta digital t’espera',
        'manual_plan_expiring' => 'El teu pla de cortesia Webnu acaba aviat',
        'payment_failed' => 'No hem pogut cobrar la teva subscripció de Webnu',
        'payment_succeeded' => 'Rebut de la teva subscripció Webnu',
        'subscription_canceled' => 'La teva subscripció de Webnu s’ha cancel·lat',
        'trial_ending' => 'La teva prova gratuïta de Webnu acaba aviat',
        'qr_code' => 'El teu QR de Webnu — :company',
        'qr_code_copies' => 'El teu QR de Webnu — :company (:copies per full)',
        'table_reservation' => 'Webnu - Reserva de taula',
    ],

    'welcome' => [
        'title' => 'Benvingut a Webnu',
        'heading' => 'Hola :name, benvingut a Webnu',
        'intro' => 'Ja tens el compte a punt. Durant <strong>:days dies</strong> gaudeixes de <strong>Pro gratis</strong>: plantilles, escanejos IA, vídeos i traduccions segons el pla Pro.',
        'next_step' => 'El següent pas és completar l’onboarding i <strong>publicar la teva carta amb QR</strong> (uns minuts).',
        'cta' => 'Continuar l’onboarding',
        'after_trial' => 'Quan acabi la prova passaràs automàticament al pla <strong>Free</strong> (la teva carta publicada continua en línia). Pots activar Pro o Plus quan vulguis des d’Ajustos.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Benvingut a Webnu',
            'heading' => 'Hola',
            'heading_named' => 'Hola, :name',
            'intro' => 'El teu compte a Webnu ja està a punt. En uns minuts pots tenir la carta digital publicada i el QR llest per imprimir.',
            'steps' => 'Comença per l’assistent: nom del negoci, plantilla, idiomes i publicar.',
            'trial' => 'Tens <strong>:days dies de prova Pro</strong> sense targeta. Si necessites ajuda, respon aquest correu.',
        ],
        'carta_inactive' => [
            'title' => 'Carta no visible',
            'heading' => 'La teva carta encara no es veu en escanejar',
            'body' => 'Si algú escaneja el QR ara, la carta no apareix perquè encara no està publicada. Activa-la des del panell o acaba l’onboarding.',
        ],
        'carta_published' => [
            'title' => 'Carta publicada',
            'heading' => 'La teva carta està publicada!',
            'visible' => 'La teva carta ja és visible en línia.',
            'visible_named' => '«:company» ja és visible en línia.',
            'body' => 'Descarrega el QR, imprimeix-lo i col·loca’l a les taules o a la barra.',
        ],
        'feature_nudge' => [
            'title' => 'Funció recomanada',
            'heading' => 'Una funció que et pot ajudar',
            'body' => 'Hi ha una funció de Webnu que encara no has fet servir i que pot millorar la teva carta.',
        ],
        'onboarding_reminder' => [
            'title' => 'Continua la teva carta',
            'heading' => 'La teva carta encara no està acabada',
            'body' => 'Vas començar a configurar Webnu però et falta algun pas. Reprèn-ho on ho vas deixar:step — normalment n’hi ha prou amb uns minuts.',
            'step' => ' (pas :step)',
        ],
        'qr_on_table' => [
            'title' => 'Posa el QR a la taula',
            'heading' => 'Encara no hi ha escanejos de la teva carta',
            'body' => 'La carta està publicada, però sense el QR a la taula o a la barra els teus clients no la veuran. Descarrega el PDF, imprimeix-lo i col·loca’l al costat de la carta física.',
        ],
        'subscription_started' => [
            'title' => 'Subscripció activada',
            'heading' => 'Subscripció activada!',
            'body' => 'Gràcies per confiar en Webnu. Ja tens accés complet a les funcions del teu pla.',
            'body_plan' => 'Gràcies per confiar en Webnu amb el pla :plan. Ja tens accés complet a les funcions del teu pla.',
        ],
        'trial_ending_soon' => [
            'title' => 'Prova a punt d’acabar',
            'heading_tomorrow' => 'La teva prova acaba demà',
            'heading_days' => 'La teva prova acaba d’aquí a :days dies',
            'body' => 'Quan acabi la prova, la teva carta continua publicada i la pots editar gratis. Amb Pro mantens els vídeos dels teus plats, els idiomes extra, la carta en PDF, totes les plantilles, l\'assistent IA i la carta sense la marca Webnu.',
        ],
        'trial_expired' => [
            'title' => 'Prova acabada',
            'heading' => 'La teva prova de Webnu ha acabat',
            'body' => 'El teu compte ha passat al pla gratuït: la teva carta continua publicada i la pots seguir editant. Els vídeos dels teus plats s\'han amagat, no esborrat. Reactiva Pro per recuperar-los juntament amb els idiomes extra, la carta en PDF, totes les plantilles i l\'assistent IA.',
        ],
        'win_back' => [
            'title' => 'Et trobem a faltar',
            'heading' => 'Tornem a posar en marxa la teva carta?',
            'body' => 'Han passat uns dies des que va acabar la teva prova. Reactiva Pro i els teus vídeos tornen a veure\'s, juntament amb els idiomes extra, totes les plantilles i l\'assistent IA.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Puja una foto o un PDF i omple la carta amb IA',
            'body' => 'Fotografia la teva carta en paper o puja un PDF: la IA importa plats, preus i al·lèrgens en minuts.',
        ],
        'locales' => [
            'subject' => 'La carta en l’idioma del mòbil del client',
            'body' => 'Activa idiomes addicionals i els teus clients veuran la carta automàticament en el seu idioma.',
        ],
        'videos' => [
            'subject' => 'Ensenya els teus plats en vídeo',
            'body' => 'Afegeix un vídeo o reel als teus plats estrella: el client veu el plat abans de demanar-lo.',
        ],
        'tvpik' => [
            'subject' => 'La teva carta a la TV del local',
            'body' => 'Amb TVPik mostres la carta digital a la pantalla del local i s’actualitza sola.',
        ],
        'qr' => [
            'subject' => 'Imprimeix el QR i col·loca’l a la taula',
            'body' => 'La teva carta està publicada però encara no té escanejos. Descarrega el QR i imprimeix-lo.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Subscripció cancel·lada',
            'heading' => 'Hola :name, la teva subscripció s’ha cancel·lat',
            'registered' => 'Hem registrat la cancel·lació de la teva subscripció a Webnu.',
            'access_until' => 'El teu accés continuarà fins al <strong>:date</strong>; després el teu compte passarà al pla Free.',
            'already_free' => 'El teu compte ja és al pla Free.',
            'data_kept' => 'Conservem totes les teves dades, cartes i configuració. Pots reactivar la subscripció quan vulguis.',
            'cta' => 'Reactivar subscripció',
            'feedback' => 'Si la cancel·lació ha estat per error o ens pots explicar què hi vas trobar a faltar, respon aquest correu i ens arribarà.',
        ],
        'manual_plan_expiring' => [
            'title' => 'El teu pla de cortesia acaba aviat',
            'heading' => 'Hola :name, el teu pla de cortesia està a punt d’acabar',
            'ends_in' => 'El pla especial que et vam assignar a Webnu acaba d’aquí a <strong>:days</strong>.',
            'ends_on' => 'El pla especial que et vam assignar a Webnu acaba el <strong>:date</strong>.',
            'ending' => 'El pla especial que et vam assignar a Webnu està a punt d’acabar.',
            'after' => 'Quan acabi tornaràs al pla base del teu compte. Si vols mantenir actives les funcions prèmium, pots contractar una subscripció ara.',
            'cta' => 'Contractar subscripció',
            'data_kept' => 'La teva carta, productes i configuració no es perden. Només canvien els límits del teu pla.',
        ],
        'payment_failed' => [
            'title' => 'Cobrament fallit',
            'heading' => 'Hola :name, no hem pogut cobrar la teva subscripció',
            'declined' => 'Acabem d’intentar renovar la teva subscripció de Webnu i el banc ha rebutjat el pagament.',
            'declined_amount' => 'Acabem d’intentar renovar la teva subscripció de Webnu per <strong>:amount</strong> i el banc ha rebutjat el pagament.',
            'update_card' => 'Si us plau, revisa o actualitza la teva targeta per evitar interrupcions a la teva carta digital.',
            'cta' => 'Actualitzar mètode de pagament',
            'view_invoice' => 'Veure factura',
            'pause' => 'Si en els propers dies no la podem cobrar, la teva subscripció quedarà en pausa i tornaràs temporalment al pla Free. Les teves dades no es perden.',
        ],
        'payment_succeeded' => [
            'title' => 'Pagament rebut',
            'heading' => 'Gràcies :name, hem rebut el teu pagament',
            'renewed' => 'La teva subscripció a Webnu s’ha renovat correctament:period.',
            'renewed_amount' => 'La teva subscripció a Webnu s’ha renovat correctament per <strong>:amount</strong>:period.',
            'nothing_to_do' => 'No has de fer res. La teva carta continua activa i totes les funcions del teu pla continuen disponibles.',
            'download_invoice' => 'Descarregar factura',
            'view_invoices' => 'Veure factures',
        ],
        'trial_ending' => [
            'title' => 'La teva prova acaba aviat',
            'heading' => 'Hola :name, la teva prova gratuïta acaba aviat',
            'ends_in' => 'El teu període de prova a <strong>Webnu</strong> acaba d’aquí a <strong>:days</strong>.',
            'ends_on' => 'El teu període de prova a <strong>Webnu</strong> acaba el <strong>:date</strong>.',
            'ending' => 'El teu període de prova a <strong>Webnu</strong> està a punt d’acabar.',
            'features' => 'Si vols continuar fent servir totes les funcions (vídeos, traduccions, plantilles prèmium, suggeriments del xef…), activa la teva subscripció ara des del panell.',
            'cta' => 'Activar subscripció',
            'free' => 'Si no fas res, el teu compte continuarà funcionant al pla <strong>Free</strong> i conservarem totes les teves dades.',
        ],
    ],

    'qr' => [
        'title' => 'El teu QR de Webnu',
        'heading' => 'El teu QR està llest',
        'intro' => 'Aquí tens el codi QR de <strong>:company</strong> en PDF, adjunt a aquest correu.',
        'copies' => 'Inclou <strong>:copies còpies per full</strong>, llestes per imprimir.',
        'single' => 'Llest per imprimir en un full A4.',
        'public_menu' => 'La teva carta pública',
        'tips' => 'Consells ràpids:',
        'tip_print' => 'Imprimeix el QR en paper mat i plastifica’l per a les teves taules.',
        'tip_share' => 'Comparteix l’enllaç a les teves xarxes socials i a Google Maps.',
        'tip_panel' => 'Pots generar més còpies o canviar el disseny des del panell de Webnu.',
        'footer' => 'Reps aquest correu perquè vas sol·licitar l’enviament del QR des del teu panell de Webnu.',
    ],

    'reservation' => [
        'heading' => 'Reserva de taula rebuda des de webnu.es',
        'date' => 'Data',
        'name' => 'Nom',
        'phone' => 'Telèfon',
        'email' => 'Correu electrònic',
        'party_size' => 'Persones',
        'notes' => 'Notes',
        'marketing_opt_out' => 'No vol rebre correus amb novetats o ofertes.',
    ],

    'reset' => [
        'subject' => 'Notificació de canvi de contrasenya',
        'greeting' => 'Hola!',
        'intro' => 'Reps aquest correu perquè hem rebut una sol·licitud per restablir la contrasenya del teu compte.',
        'action' => 'Restablir contrasenya',
        'expire' => 'Aquest enllaç per restablir la contrasenya caducarà d’aquí a :count minuts.',
        'no_action' => 'Si no has sol·licitat restablir la contrasenya, no cal que facis res més.',
    ],

    'notification' => [
        'salutation' => 'Salutacions',
        'subcopy' => 'Si tens problemes per fer clic al botó «:actionText», copia i enganxa l’URL següent al teu navegador:',
        'rights' => 'Tots els drets reservats.',
    ],
];
