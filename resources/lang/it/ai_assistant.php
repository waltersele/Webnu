<?php

// Pagina dell'assistente IA (/it/assistente-ia) e guida al collegamento.
return [
    'meta' => [
        'title' => 'Menu digitale con IA: modifica il menu del ristorante parlando con Claude o ChatGPT | Webnu',
        'description' => 'Collega il menu digitale del tuo ristorante Webnu a Claude, ChatGPT o Gemini e chiedi le modifiche con parole tue: prezzi, piatti, allergeni o un menu nuovo. Approvi tu ogni modifica.',
        'breadcrumb' => 'Assistente IA',
    ],
    'nav_cta' => 'Crea il mio menu gratis',
    'switch_label' => 'Lingua',

    'hero' => [
        'title' => 'IA per il tuo ristorante: cambia il menu parlando con il tuo assistente',
        'lead' => 'Collega Webnu a Claude, ChatGPT o Gemini e chiedi le modifiche come le chiederesti al tuo staff. L’IA prepara la modifica sul tuo menu digitale e tu la approvi con un clic.',
        'cta' => 'Crea il mio menu gratis',
        'secondary' => 'Scopri come collegarla',
        'note' => 'Inizi gratis. L’assistente IA è incluso in Pro e Plus.',
        'works_with' => 'Funziona con',
    ],

    // Menu di esempio (dati dimostrativi, non un cliente reale).
    'demo' => [
        'label' => 'Menu di esempio',
        'venue' => 'Bar della Piazza',
        'you' => 'Tu',
        'assistant' => 'La tua IA',
        'reading' => 'Leggo il tuo menu…',
        'pending' => 'In attesa di approvazione',
        'approved' => 'Approvato',
        'accept' => 'Approva',
        'new' => 'Nuovo',
        'sections' => [
            'coffee' => 'Caffetteria',
            'starters' => 'Antipasti',
            'desserts' => 'Dolci della casa',
        ],
        'items' => [
            'espresso' => 'Caffè espresso',
            'cortado' => 'Caffè macchiato',
            'latte' => 'Cappuccino',
            'bravas' => 'Patatas bravas',
            'croquetas' => 'Crocchette di prosciutto',
            'cheesecake' => 'Cheesecake',
            'flan' => 'Crème caramel',
        ],
        'step_labels' => ['Prezzi', 'Piatto nuovo', 'Sezione nuova'],
        'allergens' => 'Glutine · Uova · Latte',
        'steps' => [
            ['ask' => 'Aumenta tutti i caffè di 50 centesimi.', 'reply' => 'Ho preparato 3 modifiche di prezzo in Caffetteria. Le approvi?'],
            ['ask' => 'Aggiungi crocchette di prosciutto agli Antipasti, 8,50 €, con glutine, uova e latte.', 'reply' => 'Piatto nuovo pronto, con i suoi allergeni. Manca solo la tua approvazione.'],
            ['ask' => 'Crea una sezione dolci con cheesecake e crème caramel.', 'reply' => 'Sezione «Dolci della casa» con 2 piatti, pronta da approvare.'],
        ],
    ],

    'story' => [
        'title' => 'Tu lo chiedi. L’IA lo prepara. Tu lo approvi.',
        'lead' => 'Ecco come appare ogni richiesta sul tuo menu.',
        'caption' => 'Nulla viene pubblicato finché non lo approvi: nel tuo pannello o, se lo attivi, dicendo «sì» in chat.',
    ],

    'how' => [
        'title' => 'Come funziona',
        'items' => [
            ['t' => 'Collega la tua IA', 'd' => 'Incolli l’indirizzo di Webnu in Claude, ChatGPT o Gemini, accedi con il tuo account e autorizzi. Un paio di minuti, nulla da installare.'],
            ['t' => 'Chiedi con parole tue', 'd' => 'Scrivi o detta cosa vuoi cambiare. L’IA legge il tuo menu e prepara la modifica esatta: prezzi, piatti, allergeni, sezioni o un menu nuovo.'],
            ['t' => 'Approvi tu', 'd' => 'Ogni modifica ti aspetta in Proposte, nel tuo pannello. Se preferisci, attiva l’approvazione dalla chat e basta dire «sì». Il menu e il QR code si aggiornano subito.'],
        ],
    ],

    'examples' => [
        'title' => 'Cosa puoi chiederle',
        'items' => [
            'Aumenta tutti i caffè di 50 centesimi.',
            'Aggiungi crocchette di prosciutto agli Antipasti a 8,50 €, con glutine, uova e latte.',
            'Crea una sezione «Dolci della casa» con cheesecake e crème caramel.',
            'Preparami il menu di Natale con questi piatti: …',
            'Quali piatti non hanno una descrizione?',
            'Metti il menu del giorno a 14,50 €.',
        ],
    ],

    'connect' => [
        'title' => 'Collega la tua IA in due minuti',
        'lead' => 'Ti serve un account Webnu con piano Pro o Plus e un account del tuo assistente.',
    ],

    'trust' => [
        'title' => 'Il tuo menu, sempre sotto il tuo controllo',
        'items' => [
            ['t' => 'Niente senza il tuo sì', 'd' => 'L’IA non cambia nulla da sola. Scegli tu: approvare ogni modifica nel pannello o dire «sì» in chat.'],
            ['t' => 'Solo i tuoi menu', 'd' => 'Vede i menu del tuo account e nient’altro. Né la tua password né i tuoi dati di pagamento.'],
            ['t' => 'Scollega quando vuoi', 'd' => 'Togli l’accesso dalle impostazioni del tuo assistente, con un clic.'],
        ],
    ],

    'faq' => [
        'title' => 'Domande frequenti',
        'items' => [
            ['q' => 'L’IA può cambiare il mio menu senza che io lo sappia?', 'a' => 'No. Di base, l’IA crea solo proposte che approvi nel tuo pannello. Se attivi l’approvazione dalla chat, ti mostra ogni modifica e la applica solo quando le dici sì.'],
            ['q' => 'Che piano mi serve?', 'a' => 'L’assistente è incluso nei piani Pro e Plus di Webnu. Ti serve anche un account dell’assistente che usi (Claude, ChatGPT o Gemini), con il suo piano.'],
            ['q' => 'Quali dati vede l’IA?', 'a' => 'Solo i menu del tuo account: sezioni, piatti, prezzi e allergeni. Non vede la tua password né i dati di pagamento, e puoi scollegarla quando vuoi dall’assistente stesso.'],
            ['q' => 'Funziona con Gemini?', 'a' => 'Per ora Google permette di collegare server personalizzati nell’app web di Gemini solo agli account personali negli Stati Uniti. Altrove puoi usare Claude o ChatGPT.'],
            ['q' => 'Devo installare qualcosa?', 'a' => 'No. Incolli un indirizzo nel tuo assistente, accedi a Webnu e autorizzi. Ci vogliono un paio di minuti.'],
            ['q' => 'Cos’è MCP?', 'a' => 'È il protocollo aperto che Claude, ChatGPT e Gemini usano per collegarsi ad altre app. Webnu ha il suo server MCP, così il tuo assistente può leggere il menu e proporti modifiche.'],
        ],
    ],

    'final' => [
        'title' => 'Il tuo menu digitale, pronto oggi. La tua IA, quando vuoi.',
        'lead' => 'Fai una foto al tuo menu ed è subito digitale, con allergeni, foto e QR code. Inizia gratis; l’assistente IA è in Pro e Plus.',
        'cta' => 'Crea il mio menu gratis',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Informativa sulla privacy',
        'terms' => 'Termini e condizioni',
        'cookies' => 'Gestisci cookie',
    ],

    'guide' => [
        'url_label' => 'Indirizzo del connettore Webnu',
        'copy' => 'Copia',
        'copied' => 'Copiato!',
        'official_help' => 'Guida ufficiale',
        'menus_note' => 'I nomi dei menu sono quelli di ogni assistente a dicembre 2026 e possono cambiare. Se qualcosa non corrisponde, scrivici e ti aiutiamo.',
        'claude' => [
            'title' => 'Claude (claude.ai, computer o smartphone)',
            'steps' => [
                'Vai su <strong>claude.ai</strong> e apri <strong>Personalizza → Connettori</strong>.',
                'Premi <strong>+</strong> e scegli <strong>Aggiungi connettore personalizzato</strong>.',
                'Nome: <strong>Webnu</strong>. URL: incolla l’indirizzo qui sopra. Premi <strong>Aggiungi</strong>.',
                'Premi <strong>Connetti</strong>: si apre Webnu, accedi con il tuo account e premi <strong>Autorizza</strong>.',
                'In una conversazione, apri il menu <strong>+</strong> → <strong>Connettori</strong> e controlla che Webnu sia attivo. Puoi iniziare.',
            ],
            'note' => 'Funziona con tutti i piani di Claude (con quello gratuito, un connettore personalizzato). Nei piani Team o Enterprise lo aggiunge l’amministratore dell’organizzazione.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'Su <strong>chatgpt.com</strong>, apri <strong>Impostazioni → App</strong> (in alcuni account, «App e connettori») → <strong>Impostazioni avanzate</strong> e attiva la <strong>Modalità sviluppatore</strong>.',
                'Torna su App e premi <strong>Crea</strong>.',
                'Nome: <strong>Webnu</strong>. URL del server MCP: incolla l’indirizzo qui sopra. Autenticazione: <strong>OAuth</strong>. Accetta l’avviso e premi <strong>Crea</strong>.',
                'Si apre Webnu: accedi e premi <strong>Autorizza</strong>.',
                'In una conversazione, scegli Webnu dal menu <strong>+</strong>. ChatGPT ti chiederà conferma prima di ogni azione che crea una bozza.',
            ],
            'note' => 'La modalità sviluppatore dipende dal tuo piano ChatGPT: OpenAI la indica per Business, Enterprise ed Edu, e in altri piani a pagamento può comparire in beta. Se non la vedi, il tuo piano non ce l’ha ancora.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Attenzione:</strong> oggi Google permette di collegare server personalizzati nell’app web di Gemini solo agli account personali negli Stati Uniti, in inglese. Altrove l’opzione non compare ancora. Quando Google la aprirà, questi sono i passaggi.',
            'steps' => [
                'Su <strong>gemini.google.com</strong> (dal computer), apri <strong>Impostazioni → App</strong>.',
                'Aggiungi un’app personalizzata (server MCP) chiamata <strong>Webnu</strong> e incolla l’indirizzo qui sopra.',
                'Accedi a Webnu quando richiesto e premi <strong>Autorizza</strong>.',
            ],
            'note' => 'Nel frattempo puoi usare Claude o ChatGPT con lo stesso account Webnu.',
        ],
    ],
];
