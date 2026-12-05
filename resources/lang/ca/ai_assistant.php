<?php

// Pàgina de l'assistent d'IA (/ca/assistent-ia) i guia de connexió.
return [
    'meta' => [
        'title' => 'IA per a restaurants: canvia la carta digital parlant amb Claude o ChatGPT | Webnu',
        'description' => 'Connecta la carta digital del teu restaurant a Webnu amb Claude, ChatGPT o Gemini i demana-li els canvis amb les teves paraules: preus, plats, al·lèrgens o una carta nova. Tu aproves cada canvi.',
        'breadcrumb' => 'Assistent d’IA',
    ],
    'nav_cta' => 'Crear la meva carta gratis',
    'switch_label' => 'Idioma',

    'hero' => [
        'title' => 'IA per al teu restaurant: canvia la carta parlant amb el teu assistent',
        'lead' => 'Connecta Webnu amb Claude, ChatGPT o Gemini i demana-li els canvis com els demanaries al teu equip. La IA prepara el canvi a la teva carta digital i tu l’aproves amb un clic.',
        'cta' => 'Crear la meva carta gratis',
        'secondary' => 'Mira com es connecta',
        'note' => 'Comences gratis. L’assistent d’IA està inclòs a Pro i Plus.',
        'works_with' => 'Funciona amb',
    ],

    // Carta d'exemple (dades de demostració, no d'un client real).
    'demo' => [
        'label' => 'Carta d’exemple',
        'venue' => 'Bar La Plaça',
        'you' => 'Tu',
        'assistant' => 'La teva IA',
        'reading' => 'Llegint la teva carta…',
        'pending' => 'Pendent d’aprovar',
        'approved' => 'Acceptat',
        'accept' => 'Acceptar',
        'new' => 'Nou',
        'sections' => [
            'coffee' => 'Cafès',
            'starters' => 'Entrants',
            'desserts' => 'Postres casolanes',
        ],
        'items' => [
            'espresso' => 'Cafè sol',
            'cortado' => 'Tallat',
            'latte' => 'Cafè amb llet',
            'bravas' => 'Patates braves',
            'croquetas' => 'Croquetes de pernil',
            'cheesecake' => 'Pastís de formatge',
            'flan' => 'Flam casolà',
        ],
        'step_labels' => ['Preus', 'Plat nou', 'Secció nova'],
        'allergens' => 'Gluten · Ou · Lactis',
        'steps' => [
            ['ask' => 'Apuja 50 cèntims tots els cafès.', 'reply' => 'He preparat 3 canvis de preu a Cafès. Els aproves?'],
            ['ask' => 'Afegeix croquetes de pernil a Entrants, 8,50 €, amb gluten, ou i lactis.', 'reply' => 'Plat nou a punt, amb els seus al·lèrgens. Només falta el teu vistiplau.'],
            ['ask' => 'Crea una secció de postres amb pastís de formatge i flam.', 'reply' => 'Secció «Postres casolanes» amb 2 plats, a punt per aprovar.'],
        ],
    ],

    'story' => [
        'title' => 'Tu ho dius. La IA ho prepara. Tu ho aproves.',
        'lead' => 'Així es veu cada petició a la teva carta.',
        'caption' => 'No es publica res fins que ho aproves: al teu tauler o, si ho actives, dient «sí» al xat.',
    ],

    'how' => [
        'title' => 'Com funciona',
        'items' => [
            ['t' => 'Connecta la teva IA', 'd' => 'Enganxes l’adreça de Webnu a Claude, ChatGPT o Gemini, entres amb el teu compte i autoritzes. Un parell de minuts, sense instal·lar res.'],
            ['t' => 'Demana amb les teves paraules', 'd' => 'Escriu o dicta què vols canviar. La IA llegeix la teva carta i prepara el canvi exacte: preus, plats, al·lèrgens, seccions o una carta nova.'],
            ['t' => 'Tu ho aproves', 'd' => 'Cada canvi t’espera a Propostes, al teu tauler. Si ho prefereixes, activa acceptar des del xat i n’hi ha prou de dir-li «sí». La carta i el QR s’actualitzen al moment.'],
        ],
    ],

    'examples' => [
        'title' => 'Coses que li pots demanar',
        'items' => [
            'Apuja 50 cèntims tots els cafès.',
            'Afegeix croquetes de pernil a Entrants per 8,50 €, amb gluten, ou i lactis.',
            'Crea una secció «Postres casolanes» amb pastís de formatge i flam.',
            'Prepara’m la carta de Nadal amb aquests plats: …',
            'Quins plats no tenen descripció?',
            'Posa el menú del dia a 14,50 €.',
        ],
    ],

    'connect' => [
        'title' => 'Connecta la teva IA en dos minuts',
        'lead' => 'Necessites un compte de Webnu amb el pla Pro o Plus i un compte al teu assistent.',
    ],

    'trust' => [
        'title' => 'La teva carta, sempre sota el teu control',
        'items' => [
            ['t' => 'Res sense el teu sí', 'd' => 'La IA no canvia res pel seu compte. Tu tries: acceptar cada canvi al teu tauler o dir-li «sí» al xat.'],
            ['t' => 'Només les teves cartes', 'd' => 'Veu les cartes del teu compte i res més. Ni la teva contrasenya ni les teves dades de pagament.'],
            ['t' => 'Desconnecta quan vulguis', 'd' => 'Treus l’accés des de la configuració del teu assistent, amb un clic.'],
        ],
    ],

    'faq' => [
        'title' => 'Preguntes freqüents',
        'items' => [
            ['q' => 'La IA pot canviar la meva carta sense que jo ho sàpiga?', 'a' => 'No. Per defecte, la IA només crea propostes que acceptes al teu tauler. Si actives acceptar des del xat, t’ensenya cada canvi i només l’aplica quan li dius que sí.'],
            ['q' => 'Quin pla necessito?', 'a' => 'L’assistent està inclòs als plans Pro i Plus de Webnu. A més necessites un compte a l’assistent que facis servir (Claude, ChatGPT o Gemini), amb el seu propi pla.'],
            ['q' => 'Quines dades veu la IA?', 'a' => 'Només les cartes del teu compte: seccions, plats, preus i al·lèrgens. No veu la teva contrasenya ni les dades de pagament, i la pots desconnectar quan vulguis des del mateix assistent.'],
            ['q' => 'Funciona amb Gemini?', 'a' => 'De moment Google només permet connectar servidors propis a la web de Gemini als comptes personals dels Estats Units. Des d’aquí pots fer servir Claude o ChatGPT.'],
            ['q' => 'He d’instal·lar alguna cosa?', 'a' => 'No. Enganxes una adreça al teu assistent, inicies sessió a Webnu i autoritzes. Tarda un parell de minuts.'],
            ['q' => 'Què és MCP?', 'a' => 'És el protocol obert que fan servir Claude, ChatGPT i Gemini per connectar-se amb altres aplicacions. Webnu té el seu propi servidor MCP, així que el teu assistent pot llegir la carta i proposar-te canvis.'],
        ],
    ],

    'final' => [
        'title' => 'La teva carta digital, llesta avui. La teva IA, quan vulguis.',
        'lead' => 'Fes una foto a la teva carta i ja la tens digital, amb al·lèrgens, fotos i codi QR. Comença gratis; l’assistent d’IA és a Pro i Plus.',
        'cta' => 'Crear la meva carta gratis',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Política de privadesa',
        'terms' => 'Termes i condicions',
        'cookies' => 'Gestionar galetes',
    ],

    'guide' => [
        'url_label' => 'Adreça del connector de Webnu',
        'copy' => 'Copiar',
        'copied' => 'Copiat!',
        'official_help' => 'Ajuda oficial',
        'menus_note' => 'Els noms dels menús són els de cada assistent al desembre de 2026 i poden canviar. Si alguna cosa no coincideix, escriu-nos i t’ajudem.',
        'claude' => [
            'title' => 'Claude (claude.ai, ordinador o mòbil)',
            'steps' => [
                'Entra a <strong>claude.ai</strong> i obre <strong>Personalitzar → Connectors</strong>.',
                'Prem <strong>+</strong> i tria <strong>Afegir connector personalitzat</strong>.',
                'Nom: <strong>Webnu</strong>. URL: enganxa l’adreça de dalt. Prem <strong>Afegir</strong>.',
                'Prem <strong>Connectar</strong>: s’obre Webnu, inicies sessió amb el teu compte i prems <strong>Autoritzar</strong>.',
                'En una conversa, obre el menú <strong>+</strong> → <strong>Connectors</strong> i comprova que Webnu està activat. Ja li pots demanar coses.',
            ],
            'note' => 'Funciona en tots els plans de Claude (al gratuït, un connector personalitzat). Als plans Team o Enterprise l’afegeix l’administrador de l’organització.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'A <strong>chatgpt.com</strong>, obre <strong>Configuració → Aplicacions</strong> (en alguns comptes, «Apps i connectors») → <strong>Configuració avançada</strong> i activa el <strong>Mode desenvolupador</strong>.',
                'Torna a Aplicacions i prem <strong>Crear</strong>.',
                'Nom: <strong>Webnu</strong>. URL del servidor MCP: enganxa l’adreça de dalt. Autenticació: <strong>OAuth</strong>. Accepta l’avís i prem <strong>Crear</strong>.',
                'S’obre Webnu: inicia sessió i prem <strong>Autoritzar</strong>.',
                'En una conversa, tria Webnu al menú <strong>+</strong>. ChatGPT et demanarà confirmació abans de cada acció que creï un esborrany.',
            ],
            'note' => 'El mode desenvolupador depèn del teu pla de ChatGPT: OpenAI l’indica per a Business, Enterprise i Edu, i en altres plans de pagament pot aparèixer com a beta. Si no veus l’opció, el teu pla encara no la té.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Avís:</strong> avui Google només permet connectar servidors propis a la web de Gemini als comptes personals dels Estats Units, en anglès. Des d’aquí encara no apareix l’opció. Quan Google l’obri, aquests són els passos.',
            'steps' => [
                'A <strong>gemini.google.com</strong> (a l’ordinador), obre <strong>Configuració → Aplicacions</strong>.',
                'Afegeix una aplicació personalitzada (servidor MCP) amb el nom <strong>Webnu</strong> i enganxa l’adreça de dalt.',
                'Inicia sessió a Webnu quan t’ho demani i prem <strong>Autoritzar</strong>.',
            ],
            'note' => 'Mentrestant, pots fer servir Claude o ChatGPT amb el mateix compte de Webnu.',
        ],
    ],
];
