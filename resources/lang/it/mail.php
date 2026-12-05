<?php

/*
 * Testi delle email che Webnu invia ai suoi clienti (ristoratori).
 * Stesse chiavi in es, en, fr, de, it e ca (verificato da MailLocaleTest).
 */
return [
    'date_format' => 'd/m/Y',
    'days' => ':count giorno|:count giorni',

    'layout' => [
        'questions' => 'Domande? Scrivici a :email.',
        'panel' => 'Accedi al pannello',
        'billing' => 'Fatturazione',
    ],

    'cta' => [
        'go_to_panel' => 'Vai al pannello',
        'complete_menu' => 'Completa il mio menu',
        'download_qr' => 'Scarica il QR',
        'activate_pro' => 'Attiva Pro',
        'reactivate_pro' => 'Riattiva Pro',
        'back_to_pro' => 'Torna a Pro',
        'continue_setup' => 'Continua la configurazione',
        'publish_menu' => 'Pubblica il mio menu',
        'import_ai' => 'Importa con l’IA',
        'configure_languages' => 'Configura le lingue',
        'add_videos' => 'Aggiungi video',
        'connect_tv' => 'Collega la TV',
    ],

    'subjects' => [
        'welcome' => 'Benvenuto su Webnu — :days giorni di Pro gratis',
        'lifecycle_welcome' => 'Benvenuto su Webnu — completa il tuo menu in 10 minuti',
        'carta_inactive' => 'Il tuo menu non è ancora visibile quando si scansiona il QR',
        'carta_published' => 'Menu pronto! Scarica e stampa il tuo QR',
        'feature_nudge' => 'Una funzione di Webnu che non hai ancora usato',
        'onboarding_reminder' => 'Ti manca un passaggio per pubblicare il tuo menu',
        'qr_on_table' => 'Metti il QR sui tavoli o al bancone per ricevere visite',
        'subscription_started' => 'Abbonamento attivato — grazie per aver scelto Webnu',
        'trial_ending_tomorrow' => 'La tua prova di Webnu termina domani',
        'trial_ending_days' => 'La tua prova di Webnu termina tra :days giorni',
        'trial_expired' => 'La tua prova è terminata — riattiva Pro con un clic',
        'win_back' => 'Ripartiamo? Il tuo menu digitale ti aspetta',
        'manual_plan_expiring' => 'Il tuo piano di cortesia Webnu termina presto',
        'payment_failed' => 'Non siamo riusciti ad addebitare il tuo abbonamento Webnu',
        'payment_succeeded' => 'Ricevuta del tuo abbonamento Webnu',
        'subscription_canceled' => 'Il tuo abbonamento Webnu è stato annullato',
        'trial_ending' => 'La tua prova gratuita di Webnu termina presto',
        'qr_code' => 'Il tuo QR di Webnu — :company',
        'qr_code_copies' => 'Il tuo QR di Webnu — :company (:copies per foglio)',
        'table_reservation' => 'Webnu - Prenotazione tavolo',
    ],

    'welcome' => [
        'title' => 'Benvenuto su Webnu',
        'heading' => 'Ciao :name, benvenuto su Webnu',
        'intro' => 'Il tuo account è pronto. Per <strong>:days giorni</strong> hai <strong>Pro gratis</strong>: modelli, scansioni IA, video e traduzioni secondo il piano Pro.',
        'next_step' => 'Il prossimo passo è completare l’onboarding e <strong>pubblicare il tuo menu con QR</strong> (pochi minuti).',
        'cta' => 'Continua l’onboarding',
        'after_trial' => 'Al termine della prova passerai automaticamente al piano <strong>Free</strong> (il tuo menu pubblicato resta online). Puoi attivare Pro o Plus quando vuoi dalle Impostazioni.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Benvenuto su Webnu',
            'heading' => 'Ciao',
            'heading_named' => 'Ciao, :name',
            'intro' => 'Il tuo account Webnu è pronto. In pochi minuti puoi avere il menu digitale pubblicato e il QR pronto da stampare.',
            'steps' => 'Inizia dalla procedura guidata: nome del locale, modello, lingue e pubblicazione.',
            'trial' => 'Hai <strong>:days giorni di prova Pro</strong> senza carta. Se hai bisogno di aiuto, rispondi a questa email.',
        ],
        'carta_inactive' => [
            'title' => 'Menu non visibile',
            'heading' => 'Il tuo menu non si vede ancora quando viene scansionato',
            'body' => 'Se qualcuno scansiona il QR adesso, il menu non appare perché non è ancora pubblicato. Attivalo dal pannello o completa l’onboarding.',
        ],
        'carta_published' => [
            'title' => 'Menu pubblicato',
            'heading' => 'Il tuo menu è pubblicato!',
            'visible' => 'Il tuo menu è ora visibile online.',
            'visible_named' => '«:company» è ora visibile online.',
            'body' => 'Scarica il QR, stampalo e mettilo sui tavoli o al bancone.',
        ],
        'feature_nudge' => [
            'title' => 'Funzione consigliata',
            'heading' => 'Una funzione che può aiutarti',
            'body' => 'C’è una funzione di Webnu che non hai ancora usato e che può migliorare il tuo menu.',
        ],
        'onboarding_reminder' => [
            'title' => 'Continua il tuo menu',
            'heading' => 'Il tuo menu non è ancora completo',
            'body' => 'Hai iniziato a configurare Webnu ma ti manca qualche passaggio. Riprendi da dove avevi lasciato:step — di solito bastano pochi minuti.',
            'step' => ' (passaggio :step)',
        ],
        'qr_on_table' => [
            'title' => 'Metti il QR sui tavoli',
            'heading' => 'Il tuo menu non ha ancora scansioni',
            'body' => 'Il menu è pubblicato, ma senza il QR sui tavoli o al bancone i tuoi clienti non lo vedranno. Scarica il PDF, stampalo e mettilo accanto al menu cartaceo.',
        ],
        'subscription_started' => [
            'title' => 'Abbonamento attivato',
            'heading' => 'Abbonamento attivato!',
            'body' => 'Grazie per aver scelto Webnu. Ora hai accesso completo alle funzioni del tuo piano.',
            'body_plan' => 'Grazie per aver scelto Webnu con il piano :plan. Ora hai accesso completo alle funzioni del tuo piano.',
        ],
        'trial_ending_soon' => [
            'title' => 'Prova in scadenza',
            'heading_tomorrow' => 'La tua prova termina domani',
            'heading_days' => 'La tua prova termina tra :days giorni',
            'body' => 'Alla fine della prova il tuo menu resta online e puoi modificarlo gratis. Con Pro mantieni i video dei tuoi piatti, le lingue extra, il menu in PDF, tutti i modelli, l\'assistente IA e un menu senza il marchio Webnu.',
        ],
        'trial_expired' => [
            'title' => 'Prova terminata',
            'heading' => 'La tua prova di Webnu è terminata',
            'body' => 'Il tuo account è passato al piano gratuito: il tuo menu resta online e puoi continuare a modificarlo. I video dei tuoi piatti sono stati nascosti, non eliminati. Riattiva Pro per recuperarli insieme alle lingue extra, al menu in PDF, a tutti i modelli e all\'assistente IA.',
        ],
        'win_back' => [
            'title' => 'Ci manchi',
            'heading' => 'Rimettiamo in moto il tuo menu?',
            'body' => 'Sono passati alcuni giorni dalla fine della tua prova. Riattiva Pro e i tuoi video tornano visibili, insieme alle lingue extra, a tutti i modelli e all\'assistente IA.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Carica una foto o un PDF e compila il menu con l’IA',
            'body' => 'Fotografa il tuo menu cartaceo o carica un PDF: l’IA importa piatti, prezzi e allergeni in pochi minuti.',
        ],
        'locales' => [
            'subject' => 'Il menu nella lingua del telefono del cliente',
            'body' => 'Attiva lingue aggiuntive e i tuoi clienti vedranno automaticamente il menu nella loro lingua.',
        ],
        'videos' => [
            'subject' => 'I piatti con video vendono di più',
            'body' => 'Aggiungi un video o un reel ai tuoi piatti forti: il cliente vede il piatto prima di ordinarlo.',
        ],
        'tvpik' => [
            'subject' => 'Il tuo menu sulla TV del locale',
            'body' => 'Con TVPik mostri il menu digitale sullo schermo del locale e si aggiorna da solo.',
        ],
        'qr' => [
            'subject' => 'Stampa il QR e mettilo sui tavoli',
            'body' => 'Il tuo menu è pubblicato ma non ha ancora scansioni. Scarica il QR e stampalo.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Abbonamento annullato',
            'heading' => 'Ciao :name, il tuo abbonamento è stato annullato',
            'registered' => 'Abbiamo registrato l’annullamento del tuo abbonamento a Webnu.',
            'access_until' => 'Il tuo accesso continuerà fino al <strong>:date</strong>, poi il tuo account passerà al piano Free.',
            'already_free' => 'Il tuo account è già sul piano Free.',
            'data_kept' => 'Conserviamo tutti i tuoi dati, menu e impostazioni. Puoi riattivare l’abbonamento quando vuoi.',
            'cta' => 'Riattiva abbonamento',
            'feedback' => 'Se l’annullamento è stato un errore o vuoi raccontarci cosa ti è mancato, rispondi a questa email e ci arriverà.',
        ],
        'manual_plan_expiring' => [
            'title' => 'Il tuo piano di cortesia termina presto',
            'heading' => 'Ciao :name, il tuo piano di cortesia sta per terminare',
            'ends_in' => 'Il piano speciale che ti abbiamo assegnato su Webnu termina tra <strong>:days</strong>.',
            'ends_on' => 'Il piano speciale che ti abbiamo assegnato su Webnu termina il <strong>:date</strong>.',
            'ending' => 'Il piano speciale che ti abbiamo assegnato su Webnu sta per terminare.',
            'after' => 'Al termine tornerai al piano base del tuo account. Se vuoi mantenere attive le funzioni premium, puoi sottoscrivere un abbonamento adesso.',
            'cta' => 'Sottoscrivi abbonamento',
            'data_kept' => 'Il tuo menu, i prodotti e le impostazioni non vanno persi. Cambiano solo i limiti del tuo piano.',
        ],
        'payment_failed' => [
            'title' => 'Addebito non riuscito',
            'heading' => 'Ciao :name, non siamo riusciti ad addebitare il tuo abbonamento',
            'declined' => 'Abbiamo appena provato a rinnovare il tuo abbonamento Webnu e la banca ha rifiutato il pagamento.',
            'declined_amount' => 'Abbiamo appena provato a rinnovare il tuo abbonamento Webnu per <strong>:amount</strong> e la banca ha rifiutato il pagamento.',
            'update_card' => 'Controlla o aggiorna la tua carta per evitare interruzioni del tuo menu digitale.',
            'cta' => 'Aggiorna metodo di pagamento',
            'view_invoice' => 'Vedi fattura',
            'pause' => 'Se nei prossimi giorni non riusciremo ad addebitarlo, il tuo abbonamento verrà messo in pausa e tornerai temporaneamente al piano Free. I tuoi dati non vanno persi.',
        ],
        'payment_succeeded' => [
            'title' => 'Pagamento ricevuto',
            'heading' => 'Grazie :name, abbiamo ricevuto il tuo pagamento',
            'renewed' => 'Il tuo abbonamento a Webnu è stato rinnovato correttamente:period.',
            'renewed_amount' => 'Il tuo abbonamento a Webnu è stato rinnovato correttamente per <strong>:amount</strong>:period.',
            'nothing_to_do' => 'Non devi fare nulla. Il tuo menu resta attivo e tutte le funzioni del tuo piano continuano a essere disponibili.',
            'download_invoice' => 'Scarica fattura',
            'view_invoices' => 'Vedi fatture',
        ],
        'trial_ending' => [
            'title' => 'La tua prova termina presto',
            'heading' => 'Ciao :name, la tua prova gratuita termina presto',
            'ends_in' => 'Il tuo periodo di prova su <strong>Webnu</strong> termina tra <strong>:days</strong>.',
            'ends_on' => 'Il tuo periodo di prova su <strong>Webnu</strong> termina il <strong>:date</strong>.',
            'ending' => 'Il tuo periodo di prova su <strong>Webnu</strong> sta per terminare.',
            'features' => 'Se vuoi continuare a usare tutte le funzioni (video, traduzioni, modelli premium, suggerimenti dello chef…), attiva subito il tuo abbonamento dal pannello.',
            'cta' => 'Attiva abbonamento',
            'free' => 'Se non fai nulla, il tuo account continuerà a funzionare con il piano <strong>Free</strong> e conserveremo tutti i tuoi dati.',
        ],
    ],

    'qr' => [
        'title' => 'Il tuo QR di Webnu',
        'heading' => 'Il tuo QR è pronto',
        'intro' => 'Ecco il codice QR di <strong>:company</strong> in PDF, allegato a questa email.',
        'copies' => 'Include <strong>:copies copie per foglio</strong>, pronte da stampare.',
        'single' => 'Pronto da stampare su un foglio A4.',
        'public_menu' => 'Il tuo menu pubblico',
        'tips' => 'Consigli rapidi:',
        'tip_print' => 'Stampa il QR su carta opaca e plastificalo per i tuoi tavoli.',
        'tip_share' => 'Condividi il link sui tuoi social e su Google Maps.',
        'tip_panel' => 'Puoi generare altre copie o cambiare il design dal pannello di Webnu.',
        'footer' => 'Ricevi questa email perché hai richiesto l’invio del QR dal tuo pannello di Webnu.',
    ],

    'reservation' => [
        'heading' => 'Prenotazione tavolo ricevuta da webnu.es',
        'date' => 'Data',
        'name' => 'Nome',
        'phone' => 'Telefono',
        'email' => 'Email',
        'party_size' => 'Persone',
        'notes' => 'Note',
        'marketing_opt_out' => 'Non vuole ricevere email con novità o offerte.',
    ],

    'reset' => [
        'subject' => 'Notifica di reimpostazione della password',
        'greeting' => 'Ciao!',
        'intro' => 'Ricevi questa email perché abbiamo ricevuto una richiesta di reimpostazione della password del tuo account.',
        'action' => 'Reimposta password',
        'expire' => 'Questo link per reimpostare la password scadrà tra :count minuti.',
        'no_action' => 'Se non hai richiesto la reimpostazione della password, non devi fare nulla.',
    ],

    'notification' => [
        'salutation' => 'Un saluto',
        'subcopy' => 'Se hai problemi a cliccare il pulsante «:actionText», copia e incolla l’URL qui sotto nel tuo browser:',
        'rights' => 'Tutti i diritti riservati.',
    ],
];
