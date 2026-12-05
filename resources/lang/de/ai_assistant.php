<?php

// KI-Assistent-Seite (/de/ki-assistent) und Verbindungsanleitung.
return [
    'meta' => [
        'title' => 'KI fürs Restaurant: digitale Speisekarte im Chat mit Claude oder ChatGPT ändern | Webnu',
        'description' => 'Verbinde die digitale Speisekarte deines Restaurants bei Webnu mit Claude, ChatGPT oder Gemini und bitte in deinen Worten um Änderungen: Preise, Gerichte, Allergene oder eine neue Karte. Du bestätigst jede Änderung.',
        'breadcrumb' => 'KI-Assistent',
    ],
    'nav_cta' => 'Kostenlose Karte erstellen',
    'switch_label' => 'Sprache',

    'hero' => [
        'title' => 'KI für dein Restaurant: ändere die Speisekarte im Gespräch mit deinem Assistenten',
        'lead' => 'Verbinde Webnu mit Claude, ChatGPT oder Gemini und bitte um Änderungen, wie du es bei deinem Team tun würdest. Die KI bereitet die Änderung an deiner digitalen Speisekarte vor und du bestätigst sie mit einem Klick.',
        'cta' => 'Kostenlose Karte erstellen',
        'secondary' => 'So verbindest du sie',
        'note' => 'Du startest kostenlos. Der KI-Assistent ist in Pro und Plus enthalten.',
        'works_with' => 'Funktioniert mit',
    ],

    // Beispielkarte (Demodaten, kein echter Kunde).
    'demo' => [
        'label' => 'Beispielkarte',
        'venue' => 'Café am Markt',
        'you' => 'Du',
        'assistant' => 'Deine KI',
        'reading' => 'Lese deine Karte…',
        'pending' => 'Wartet auf Freigabe',
        'approved' => 'Freigegeben',
        'accept' => 'Freigeben',
        'new' => 'Neu',
        'sections' => [
            'coffee' => 'Kaffee',
            'starters' => 'Vorspeisen',
            'desserts' => 'Hausgemachte Desserts',
        ],
        'items' => [
            'espresso' => 'Espresso',
            'cortado' => 'Cortado',
            'latte' => 'Milchkaffee',
            'bravas' => 'Patatas bravas',
            'croquetas' => 'Schinkenkroketten',
            'cheesecake' => 'Käsekuchen',
            'flan' => 'Hausgemachter Flan',
        ],
        'step_labels' => ['Preise', 'Neues Gericht', 'Neue Rubrik'],
        'allergens' => 'Gluten · Ei · Milch',
        'steps' => [
            ['ask' => 'Erhöhe alle Kaffees um 50 Cent.', 'reply' => 'Ich habe 3 Preisänderungen bei Kaffee vorbereitet. Gibst du sie frei?'],
            ['ask' => 'Füge Schinkenkroketten zu den Vorspeisen hinzu, 8,50 €, mit Gluten, Ei und Milch.', 'reply' => 'Neues Gericht fertig, inklusive Allergene. Es fehlt nur deine Freigabe.'],
            ['ask' => 'Lege eine Dessert-Rubrik mit Käsekuchen und Flan an.', 'reply' => 'Rubrik „Hausgemachte Desserts“ mit 2 Gerichten, bereit zur Freigabe.'],
        ],
    ],

    'story' => [
        'title' => 'Du sagst es. Die KI bereitet es vor. Du gibst es frei.',
        'lead' => 'So sieht jede Anfrage auf deiner Karte aus.',
        'caption' => 'Nichts wird veröffentlicht, bevor du es freigibst: in deinem Dashboard oder, wenn du es einschaltest, mit einem „Ja“ im Chat.',
    ],

    'how' => [
        'title' => 'So funktioniert es',
        'items' => [
            ['t' => 'Verbinde deine KI', 'd' => 'Füge die Webnu-Adresse in Claude, ChatGPT oder Gemini ein, melde dich mit deinem Konto an und erlaube den Zugriff. Zwei Minuten, nichts zu installieren.'],
            ['t' => 'Frag in deinen Worten', 'd' => 'Schreib oder diktiere, was du ändern willst. Die KI liest deine Karte und bereitet die genaue Änderung vor: Preise, Gerichte, Allergene, Rubriken oder eine neue Karte.'],
            ['t' => 'Du gibst frei', 'd' => 'Jede Änderung wartet in deinem Dashboard unter Vorschläge. Wenn du willst, schalte die Freigabe im Chat ein – dann reicht ein „Ja“. Karte und QR-Code sind sofort aktuell.'],
        ],
    ],

    'examples' => [
        'title' => 'Was du sie fragen kannst',
        'items' => [
            'Erhöhe alle Kaffees um 50 Cent.',
            'Füge Schinkenkroketten zu den Vorspeisen für 8,50 € hinzu, mit Gluten, Ei und Milch.',
            'Lege eine Rubrik „Hausgemachte Desserts“ mit Käsekuchen und Flan an.',
            'Stell meine Weihnachtskarte mit diesen Gerichten zusammen: …',
            'Welche Gerichte haben keine Beschreibung?',
            'Setz das Mittagsmenü auf 14,50 €.',
        ],
    ],

    'connect' => [
        'title' => 'Verbinde deine KI in zwei Minuten',
        'lead' => 'Du brauchst ein Webnu-Konto mit Pro oder Plus und ein Konto bei deinem Assistenten.',
    ],

    'trust' => [
        'title' => 'Deine Karte, immer unter deiner Kontrolle',
        'items' => [
            ['t' => 'Nichts ohne dein Ja', 'd' => 'Die KI ändert nichts von selbst. Du entscheidest: jede Änderung im Dashboard freigeben oder im Chat „ja“ sagen.'],
            ['t' => 'Nur deine Karten', 'd' => 'Sie sieht die Karten deines Kontos und sonst nichts. Weder dein Passwort noch deine Zahlungsdaten.'],
            ['t' => 'Jederzeit trennen', 'd' => 'Du entziehst den Zugriff mit einem Klick in den Einstellungen deines Assistenten.'],
        ],
    ],

    'faq' => [
        'title' => 'Häufige Fragen',
        'items' => [
            ['q' => 'Kann die KI meine Karte ändern, ohne dass ich es merke?', 'a' => 'Nein. Standardmäßig erstellt die KI nur Vorschläge, die du in deinem Dashboard freigibst. Wenn du die Freigabe im Chat einschaltest, zeigt sie dir jede Änderung und übernimmt sie erst, wenn du ja sagst.'],
            ['q' => 'Welchen Tarif brauche ich?', 'a' => 'Der Assistent ist in den Webnu-Tarifen Pro und Plus enthalten. Außerdem brauchst du ein Konto bei deinem Assistenten (Claude, ChatGPT oder Gemini) mit dessen eigenem Tarif.'],
            ['q' => 'Welche Daten sieht die KI?', 'a' => 'Nur die Karten deines Kontos: Rubriken, Gerichte, Preise und Allergene. Sie sieht weder dein Passwort noch deine Zahlungsdaten, und du kannst sie jederzeit im Assistenten trennen.'],
            ['q' => 'Funktioniert es mit Gemini?', 'a' => 'Google erlaubt eigene Server in der Gemini-Web-App derzeit nur für private Konten in den USA. Anderswo nutzt du Claude oder ChatGPT.'],
            ['q' => 'Muss ich etwas installieren?', 'a' => 'Nein. Du fügst eine Adresse in deinen Assistenten ein, meldest dich bei Webnu an und erlaubst den Zugriff. Das dauert zwei Minuten.'],
            ['q' => 'Was ist MCP?', 'a' => 'Das offene Protokoll, mit dem sich Claude, ChatGPT und Gemini mit anderen Apps verbinden. Webnu hat einen eigenen MCP-Server, damit dein Assistent deine Karte lesen und dir Änderungen vorschlagen kann.'],
        ],
    ],

    'final' => [
        'title' => 'Deine digitale Speisekarte, heute fertig. Deine KI, wann du willst.',
        'lead' => 'Fotografiere deine Karte und sie ist digital, mit Allergenen, Fotos und QR-Code. Starte kostenlos; der KI-Assistent ist in Pro und Plus enthalten.',
        'cta' => 'Kostenlose Karte erstellen',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Datenschutz',
        'terms' => 'AGB',
        'cookies' => 'Cookies verwalten',
    ],

    'guide' => [
        'url_label' => 'Adresse des Webnu-Connectors',
        'copy' => 'Kopieren',
        'copied' => 'Kopiert!',
        'official_help' => 'Offizielle Hilfe',
        'menus_note' => 'Die Menünamen entsprechen dem Stand der Assistenten im Dezember 2026 und können sich ändern. Wenn etwas nicht passt, schreib uns und wir helfen dir.',
        'claude' => [
            'title' => 'Claude (claude.ai, Desktop oder Handy)',
            'steps' => [
                'Öffne <strong>claude.ai</strong> und dann <strong>Anpassen → Connectors</strong>.',
                'Klicke auf <strong>+</strong> und wähle <strong>Benutzerdefinierten Connector hinzufügen</strong>.',
                'Name: <strong>Webnu</strong>. URL: die Adresse oben einfügen. Klicke auf <strong>Hinzufügen</strong>.',
                'Klicke auf <strong>Verbinden</strong>: Webnu öffnet sich, du meldest dich an und klickst auf <strong>Autorisieren</strong>.',
                'Öffne in einem Chat das Menü <strong>+</strong> → <strong>Connectors</strong> und prüfe, ob Webnu aktiv ist. Los geht’s.',
            ],
            'note' => 'Funktioniert in allen Claude-Tarifen (im kostenlosen Tarif ein benutzerdefinierter Connector). Bei Team oder Enterprise fügt ihn der Admin der Organisation hinzu.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'Öffne auf <strong>chatgpt.com</strong> <strong>Einstellungen → Apps</strong> (bei manchen Konten „Apps & Connectors“) → <strong>Erweiterte Einstellungen</strong> und aktiviere den <strong>Entwicklermodus</strong>.',
                'Geh zurück zu Apps und klicke auf <strong>Erstellen</strong>.',
                'Name: <strong>Webnu</strong>. URL des MCP-Servers: die Adresse oben einfügen. Authentifizierung: <strong>OAuth</strong>. Hinweis bestätigen und auf <strong>Erstellen</strong> klicken.',
                'Webnu öffnet sich: anmelden und auf <strong>Autorisieren</strong> klicken.',
                'Wähle in einem Chat Webnu im Menü <strong>+</strong>. ChatGPT fragt vor jeder Aktion, die einen Entwurf erstellt, nach deiner Bestätigung.',
            ],
            'note' => 'Der Entwicklermodus hängt von deinem ChatGPT-Tarif ab: OpenAI nennt ihn für Business, Enterprise und Edu, in anderen kostenpflichtigen Tarifen kann er als Beta erscheinen. Siehst du ihn nicht, hat dein Tarif ihn noch nicht.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Hinweis:</strong> Google erlaubt eigene Server in der Gemini-Web-App derzeit nur für private Konten in den USA, auf Englisch. Anderswo erscheint die Option noch nicht. Sobald Google sie öffnet, sind das die Schritte.',
            'steps' => [
                'Öffne <strong>gemini.google.com</strong> (am Computer) und dann <strong>Einstellungen → Apps</strong>.',
                'Füge eine benutzerdefinierte App (MCP-Server) mit dem Namen <strong>Webnu</strong> hinzu und füge die Adresse oben ein.',
                'Melde dich bei Webnu an, wenn du gefragt wirst, und klicke auf <strong>Autorisieren</strong>.',
            ],
            'note' => 'Bis dahin kannst du Claude oder ChatGPT mit demselben Webnu-Konto nutzen.',
        ],
    ],
];
