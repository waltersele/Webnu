<?php

/*
 * Texte der E-Mails, die Webnu an seine Kunden (Restaurantbetreiber) sendet.
 * Gleiche Schlüssel in es, en, fr, de, it und ca (geprüft von MailLocaleTest).
 */
return [
    'date_format' => 'd.m.Y',
    'days' => ':count Tag|:count Tagen',

    'layout' => [
        'questions' => 'Fragen? Schreib uns an :email.',
        'panel' => 'Zum Dashboard',
        'billing' => 'Abrechnung',
    ],

    'cta' => [
        'go_to_panel' => 'Zum Dashboard',
        'complete_menu' => 'Meine Speisekarte fertigstellen',
        'download_qr' => 'QR herunterladen',
        'activate_pro' => 'Pro aktivieren',
        'reactivate_pro' => 'Pro reaktivieren',
        'back_to_pro' => 'Zurück zu Pro',
        'continue_setup' => 'Einrichtung fortsetzen',
        'publish_menu' => 'Meine Speisekarte veröffentlichen',
        'import_ai' => 'Mit KI importieren',
        'configure_languages' => 'Sprachen einrichten',
        'add_videos' => 'Videos hinzufügen',
        'connect_tv' => 'TV verbinden',
    ],

    'subjects' => [
        'welcome' => 'Willkommen bei Webnu — :days Tage Pro gratis',
        'lifecycle_welcome' => 'Willkommen bei Webnu — stelle deine Speisekarte in 10 Minuten fertig',
        'carta_inactive' => 'Deine Speisekarte ist beim Scannen des QR noch nicht sichtbar',
        'carta_published' => 'Deine Speisekarte ist fertig! Lade deinen QR herunter und drucke ihn aus',
        'feature_nudge' => 'Eine Webnu-Funktion, die du noch nicht genutzt hast',
        'onboarding_reminder' => 'Nur noch ein Schritt bis zur Veröffentlichung deiner Speisekarte',
        'qr_on_table' => 'Stell den QR auf die Tische oder an die Bar, um Besuche zu bekommen',
        'subscription_started' => 'Abo aktiviert — danke für dein Vertrauen in Webnu',
        'trial_ending_tomorrow' => 'Deine Webnu-Testphase endet morgen',
        'trial_ending_days' => 'Deine Webnu-Testphase endet in :days Tagen',
        'trial_expired' => 'Deine Testphase ist abgelaufen — reaktiviere Pro mit einem Klick',
        'win_back' => 'Starten wir wieder? Deine digitale Speisekarte wartet auf dich',
        'manual_plan_expiring' => 'Dein Webnu-Kulanztarif endet bald',
        'payment_failed' => 'Wir konnten dein Webnu-Abo nicht abbuchen',
        'payment_succeeded' => 'Beleg für dein Webnu-Abo',
        'subscription_canceled' => 'Dein Webnu-Abo wurde gekündigt',
        'trial_ending' => 'Deine kostenlose Webnu-Testphase endet bald',
        'qr_code' => 'Dein Webnu-QR — :company',
        'qr_code_copies' => 'Dein Webnu-QR — :company (:copies pro Blatt)',
        'table_reservation' => 'Webnu - Tischreservierung',
    ],

    'welcome' => [
        'title' => 'Willkommen bei Webnu',
        'heading' => 'Hallo :name, willkommen bei Webnu',
        'intro' => 'Dein Konto ist startklar. <strong>:days Tage</strong> lang nutzt du <strong>Pro gratis</strong>: Vorlagen, KI-Scans, Videos und Übersetzungen gemäß dem Pro-Tarif.',
        'next_step' => 'Der nächste Schritt: Schließe das Onboarding ab und <strong>veröffentliche deine Speisekarte mit QR</strong> (dauert nur ein paar Minuten).',
        'cta' => 'Onboarding fortsetzen',
        'after_trial' => 'Wenn die Testphase endet, wechselst du automatisch in den <strong>Free</strong>-Tarif (deine veröffentlichte Speisekarte bleibt online). Du kannst Pro oder Plus jederzeit in den Einstellungen aktivieren.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Willkommen bei Webnu',
            'heading' => 'Hallo',
            'heading_named' => 'Hallo :name',
            'intro' => 'Dein Webnu-Konto ist startklar. In wenigen Minuten kannst du deine digitale Speisekarte veröffentlichen und den QR druckfertig haben.',
            'steps' => 'Starte mit dem Assistenten: Name des Lokals, Vorlage, Sprachen und veröffentlichen.',
            'trial' => 'Du hast <strong>:days Tage Pro zum Testen</strong>, ohne Kreditkarte. Wenn du Hilfe brauchst, antworte einfach auf diese E-Mail.',
        ],
        'carta_inactive' => [
            'title' => 'Speisekarte nicht sichtbar',
            'heading' => 'Deine Speisekarte erscheint beim Scannen noch nicht',
            'body' => 'Wenn jetzt jemand den QR scannt, erscheint die Speisekarte nicht, weil sie noch nicht veröffentlicht ist. Aktiviere sie im Dashboard oder schließe das Onboarding ab.',
        ],
        'carta_published' => [
            'title' => 'Speisekarte veröffentlicht',
            'heading' => 'Deine Speisekarte ist veröffentlicht!',
            'visible' => 'Deine Speisekarte ist jetzt online sichtbar.',
            'visible_named' => '„:company“ ist jetzt online sichtbar.',
            'body' => 'Lade den QR herunter, drucke ihn aus und stell ihn auf die Tische oder an die Bar.',
        ],
        'feature_nudge' => [
            'title' => 'Empfohlene Funktion',
            'heading' => 'Eine Funktion, die dir helfen kann',
            'body' => 'Es gibt eine Webnu-Funktion, die du noch nicht genutzt hast und die deine Speisekarte verbessern kann.',
        ],
        'onboarding_reminder' => [
            'title' => 'Mach mit deiner Speisekarte weiter',
            'heading' => 'Deine Speisekarte ist noch nicht fertig',
            'body' => 'Du hast angefangen, Webnu einzurichten, aber es fehlt noch ein Schritt. Mach dort weiter, wo du aufgehört hast:step — meist reichen ein paar Minuten.',
            'step' => ' (Schritt :step)',
        ],
        'qr_on_table' => [
            'title' => 'Stell den QR auf die Tische',
            'heading' => 'Deine Speisekarte wurde noch nicht gescannt',
            'body' => 'Die Speisekarte ist veröffentlicht, aber ohne den QR auf den Tischen oder an der Bar sehen deine Gäste sie nicht. Lade das PDF herunter, drucke es aus und stell es neben die gedruckte Karte.',
        ],
        'subscription_started' => [
            'title' => 'Abo aktiviert',
            'heading' => 'Abo aktiviert!',
            'body' => 'Danke für dein Vertrauen in Webnu. Du hast jetzt vollen Zugriff auf alle Funktionen deines Tarifs.',
            'body_plan' => 'Danke für dein Vertrauen in Webnu mit dem Tarif :plan. Du hast jetzt vollen Zugriff auf alle Funktionen deines Tarifs.',
        ],
        'trial_ending_soon' => [
            'title' => 'Testphase endet',
            'heading_tomorrow' => 'Deine Testphase endet morgen',
            'heading_days' => 'Deine Testphase endet in :days Tagen',
            'body' => 'Nach der Testphase bleibt deine Karte online und du kannst sie kostenlos bearbeiten. Mit Pro behältst du die Videos deiner Gerichte, die zusätzlichen Sprachen, die PDF-Karte, alle Vorlagen, den KI-Assistenten und eine Karte ohne Webnu-Branding.',
        ],
        'trial_expired' => [
            'title' => 'Testphase beendet',
            'heading' => 'Deine Webnu-Testphase ist beendet',
            'body' => 'Dein Konto ist jetzt im kostenlosen Plan: Deine Karte bleibt online und du kannst sie weiter bearbeiten. Die Videos deiner Gerichte wurden ausgeblendet, nicht gelöscht. Aktiviere Pro wieder, um sie zurückzubekommen – zusammen mit den zusätzlichen Sprachen, der PDF-Karte, allen Vorlagen und dem KI-Assistenten.',
        ],
        'win_back' => [
            'title' => 'Wir vermissen dich',
            'heading' => 'Bringen wir deine Speisekarte wieder in Schwung?',
            'body' => 'Deine Testphase ist seit ein paar Tagen vorbei. Aktiviere Pro wieder und deine Videos sind zurück – zusammen mit den zusätzlichen Sprachen, allen Vorlagen und dem KI-Assistenten.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Foto oder PDF hochladen und die Speisekarte mit KI füllen',
            'body' => 'Fotografiere deine gedruckte Speisekarte oder lade ein PDF hoch: Die KI importiert Gerichte, Preise und Allergene in wenigen Minuten.',
        ],
        'locales' => [
            'subject' => 'Die Speisekarte in der Sprache des Handys deiner Gäste',
            'body' => 'Aktiviere zusätzliche Sprachen und deine Gäste sehen die Speisekarte automatisch in ihrer Sprache.',
        ],
        'videos' => [
            'subject' => 'Gerichte mit Video verkaufen sich besser',
            'body' => 'Füge deinen Top-Gerichten ein Video oder Reel hinzu: Der Gast sieht das Gericht, bevor er es bestellt.',
        ],
        'tvpik' => [
            'subject' => 'Deine Speisekarte auf dem TV in deinem Lokal',
            'body' => 'Mit TVPik zeigst du die digitale Speisekarte auf dem Bildschirm in deinem Lokal und sie aktualisiert sich von selbst.',
        ],
        'qr' => [
            'subject' => 'Drucke den QR aus und stell ihn auf die Tische',
            'body' => 'Deine Speisekarte ist veröffentlicht, wurde aber noch nicht gescannt. Lade den QR herunter und drucke ihn aus.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Abo gekündigt',
            'heading' => 'Hallo :name, dein Abo wurde gekündigt',
            'registered' => 'Wir haben die Kündigung deines Webnu-Abos erfasst.',
            'access_until' => 'Dein Zugang bleibt bis zum <strong>:date</strong> bestehen, danach wechselt dein Konto in den Free-Tarif.',
            'already_free' => 'Dein Konto ist bereits im Free-Tarif.',
            'data_kept' => 'Wir behalten alle deine Daten, Speisekarten und Einstellungen. Du kannst dein Abo jederzeit reaktivieren.',
            'cta' => 'Abo reaktivieren',
            'feedback' => 'Falls die Kündigung ein Versehen war oder du uns sagen möchtest, was dir gefehlt hat: Antworte einfach auf diese E-Mail, dann erreicht uns deine Nachricht.',
        ],
        'manual_plan_expiring' => [
            'title' => 'Dein Kulanztarif endet bald',
            'heading' => 'Hallo :name, dein Kulanztarif läuft bald ab',
            'ends_in' => 'Der Sondertarif, den wir dir bei Webnu zugewiesen haben, endet in <strong>:days</strong>.',
            'ends_on' => 'Der Sondertarif, den wir dir bei Webnu zugewiesen haben, endet am <strong>:date</strong>.',
            'ending' => 'Der Sondertarif, den wir dir bei Webnu zugewiesen haben, läuft bald ab.',
            'after' => 'Danach kehrst du zum Basistarif deines Kontos zurück. Wenn du die Premium-Funktionen aktiv halten möchtest, kannst du jetzt ein Abo abschließen.',
            'cta' => 'Abo abschließen',
            'data_kept' => 'Deine Speisekarte, Produkte und Einstellungen gehen nicht verloren. Nur die Limits deines Tarifs ändern sich.',
        ],
        'payment_failed' => [
            'title' => 'Zahlung fehlgeschlagen',
            'heading' => 'Hallo :name, wir konnten dein Abo nicht abbuchen',
            'declined' => 'Wir haben gerade versucht, dein Webnu-Abo zu verlängern, und die Bank hat die Zahlung abgelehnt.',
            'declined_amount' => 'Wir haben gerade versucht, dein Webnu-Abo über <strong>:amount</strong> zu verlängern, und die Bank hat die Zahlung abgelehnt.',
            'update_card' => 'Bitte überprüfe oder aktualisiere deine Karte, um Unterbrechungen deiner digitalen Speisekarte zu vermeiden.',
            'cta' => 'Zahlungsmethode aktualisieren',
            'view_invoice' => 'Rechnung ansehen',
            'pause' => 'Wenn wir den Betrag in den nächsten Tagen nicht abbuchen können, wird dein Abo pausiert und du wechselst vorübergehend in den Free-Tarif. Deine Daten gehen nicht verloren.',
        ],
        'payment_succeeded' => [
            'title' => 'Zahlung erhalten',
            'heading' => 'Danke :name, wir haben deine Zahlung erhalten',
            'renewed' => 'Dein Webnu-Abo wurde erfolgreich verlängert:period.',
            'renewed_amount' => 'Dein Webnu-Abo wurde erfolgreich über <strong>:amount</strong> verlängert:period.',
            'nothing_to_do' => 'Du musst nichts tun. Deine Speisekarte bleibt aktiv und alle Funktionen deines Tarifs stehen dir weiterhin zur Verfügung.',
            'download_invoice' => 'Rechnung herunterladen',
            'view_invoices' => 'Rechnungen ansehen',
        ],
        'trial_ending' => [
            'title' => 'Deine Testphase endet bald',
            'heading' => 'Hallo :name, deine kostenlose Testphase endet bald',
            'ends_in' => 'Deine Testphase bei <strong>Webnu</strong> endet in <strong>:days</strong>.',
            'ends_on' => 'Deine Testphase bei <strong>Webnu</strong> endet am <strong>:date</strong>.',
            'ending' => 'Deine Testphase bei <strong>Webnu</strong> läuft bald ab.',
            'features' => 'Wenn du weiterhin alle Funktionen nutzen möchtest (Videos, Übersetzungen, Premium-Vorlagen, Empfehlungen des Küchenchefs …), aktiviere jetzt dein Abo im Dashboard.',
            'cta' => 'Abo aktivieren',
            'free' => 'Wenn du nichts tust, läuft dein Konto im <strong>Free</strong>-Tarif weiter und wir behalten alle deine Daten.',
        ],
    ],

    'qr' => [
        'title' => 'Dein Webnu-QR',
        'heading' => 'Dein QR ist fertig',
        'intro' => 'Hier ist der QR-Code von <strong>:company</strong> als PDF im Anhang dieser E-Mail.',
        'copies' => 'Er enthält <strong>:copies Exemplare pro Blatt</strong>, druckfertig.',
        'single' => 'Druckfertig auf einem A4-Blatt.',
        'public_menu' => 'Deine öffentliche Speisekarte',
        'tips' => 'Kurze Tipps:',
        'tip_print' => 'Drucke den QR auf mattem Papier und laminiere ihn für deine Tische.',
        'tip_share' => 'Teile den Link in deinen sozialen Netzwerken und auf Google Maps.',
        'tip_panel' => 'Im Webnu-Dashboard kannst du weitere Exemplare erstellen oder das Design ändern.',
        'footer' => 'Du erhältst diese E-Mail, weil du den Versand des QR in deinem Webnu-Dashboard angefordert hast.',
    ],

    'reservation' => [
        'heading' => 'Tischreservierung über webnu.es erhalten',
        'date' => 'Datum',
        'name' => 'Name',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'party_size' => 'Personen',
        'notes' => 'Anmerkungen',
        'marketing_opt_out' => 'Möchte keine E-Mails mit Neuigkeiten oder Angeboten erhalten.',
    ],

    'reset' => [
        'subject' => 'Passwort zurücksetzen',
        'greeting' => 'Hallo!',
        'intro' => 'Du erhältst diese E-Mail, weil wir eine Anfrage zum Zurücksetzen des Passworts für dein Konto erhalten haben.',
        'action' => 'Passwort zurücksetzen',
        'expire' => 'Dieser Link zum Zurücksetzen des Passworts läuft in :count Minuten ab.',
        'no_action' => 'Wenn du kein Zurücksetzen des Passworts angefordert hast, musst du nichts weiter tun.',
    ],

    'notification' => [
        'salutation' => 'Viele Grüße',
        'subcopy' => 'Wenn du Probleme beim Klicken auf die Schaltfläche „:actionText“ hast, kopiere die folgende URL und füge sie in deinen Browser ein:',
        'rights' => 'Alle Rechte vorbehalten.',
    ],
];
