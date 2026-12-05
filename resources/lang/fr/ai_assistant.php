<?php

// Page de l'assistant IA (/fr/assistant-ia) et guide de connexion.
return [
    'meta' => [
        'title' => 'IA pour restaurant : modifiez votre menu digital en parlant à Claude ou ChatGPT | Webnu',
        'description' => 'Connectez le menu digital de votre restaurant Webnu à Claude, ChatGPT ou Gemini et demandez les changements avec vos mots : prix, plats, allergènes ou une nouvelle carte. Vous validez chaque changement.',
        'breadcrumb' => 'Assistant IA',
    ],
    'nav_cta' => 'Créer ma carte gratuite',
    'switch_label' => 'Langue',

    'hero' => [
        'title' => 'IA pour votre restaurant : modifiez la carte en parlant à votre assistant',
        'lead' => 'Connectez Webnu à Claude, ChatGPT ou Gemini et demandez les changements comme vous le feriez à votre équipe. L’IA prépare le changement sur votre menu digital et vous le validez d’un clic.',
        'cta' => 'Créer ma carte gratuite',
        'secondary' => 'Voir comment le connecter',
        'note' => 'Vous commencez gratuitement. L’assistant IA est inclus dans Pro et Plus.',
        'works_with' => 'Compatible avec',
    ],

    // Carte d'exemple (données de démonstration, pas un vrai client).
    'demo' => [
        'label' => 'Carte d’exemple',
        'venue' => 'Café de la Place',
        'you' => 'Vous',
        'assistant' => 'Votre IA',
        'reading' => 'Lecture de votre carte…',
        'pending' => 'En attente de validation',
        'approved' => 'Validé',
        'accept' => 'Valider',
        'new' => 'Nouveau',
        'sections' => [
            'coffee' => 'Cafés',
            'starters' => 'Entrées',
            'desserts' => 'Desserts maison',
        ],
        'items' => [
            'espresso' => 'Expresso',
            'cortado' => 'Noisette',
            'latte' => 'Café crème',
            'bravas' => 'Patatas bravas',
            'croquetas' => 'Croquettes de jambon',
            'cheesecake' => 'Cheesecake',
            'flan' => 'Flan maison',
        ],
        'step_labels' => ['Prix', 'Nouveau plat', 'Nouvelle rubrique'],
        'allergens' => 'Gluten · Œuf · Lait',
        'steps' => [
            ['ask' => 'Augmente tous les cafés de 50 centimes.', 'reply' => 'J’ai préparé 3 changements de prix dans Cafés. Vous les validez ?'],
            ['ask' => 'Ajoute des croquettes de jambon aux Entrées, 8,50 €, avec gluten, œuf et lait.', 'reply' => 'Nouveau plat prêt, allergènes compris. Il ne manque que votre validation.'],
            ['ask' => 'Crée une rubrique desserts avec cheesecake et flan.', 'reply' => 'Rubrique « Desserts maison » avec 2 plats, prête à valider.'],
        ],
    ],

    'story' => [
        'title' => 'Vous le dites. L’IA le prépare. Vous validez.',
        'lead' => 'Voici comment chaque demande apparaît sur votre carte.',
        'caption' => 'Rien n’est publié tant que vous ne l’avez pas validé : dans votre espace ou, si vous l’activez, en disant « oui » dans le chat.',
    ],

    'how' => [
        'title' => 'Comment ça marche',
        'items' => [
            ['t' => 'Connectez votre IA', 'd' => 'Collez l’adresse de Webnu dans Claude, ChatGPT ou Gemini, connectez-vous à votre compte et autorisez. Deux minutes, rien à installer.'],
            ['t' => 'Demandez avec vos mots', 'd' => 'Écrivez ou dictez ce que vous voulez changer. L’IA lit votre carte et prépare le changement exact : prix, plats, allergènes, rubriques ou une nouvelle carte.'],
            ['t' => 'Vous validez', 'd' => 'Chaque changement vous attend dans Propositions, dans votre espace. Si vous préférez, activez la validation depuis le chat : il suffit de dire « oui ». Votre carte et votre QR code se mettent à jour aussitôt.'],
        ],
    ],

    'examples' => [
        'title' => 'Ce que vous pouvez lui demander',
        'items' => [
            'Augmente tous les cafés de 50 centimes.',
            'Ajoute des croquettes de jambon aux Entrées à 8,50 €, avec gluten, œuf et lait.',
            'Crée une rubrique « Desserts maison » avec cheesecake et flan.',
            'Prépare ma carte de Noël avec ces plats : …',
            'Quels plats n’ont pas de description ?',
            'Passe le menu du jour à 14,50 €.',
        ],
    ],

    'connect' => [
        'title' => 'Connectez votre IA en deux minutes',
        'lead' => 'Il vous faut un compte Webnu avec l’offre Pro ou Plus et un compte chez votre assistant.',
    ],

    'trust' => [
        'title' => 'Votre carte, toujours sous votre contrôle',
        'items' => [
            ['t' => 'Rien sans votre oui', 'd' => 'L’IA ne change rien d’elle-même. Vous choisissez : valider chaque changement dans votre espace ou dire « oui » dans le chat.'],
            ['t' => 'Uniquement vos cartes', 'd' => 'Elle voit les cartes de votre compte et rien d’autre. Ni votre mot de passe ni vos données de paiement.'],
            ['t' => 'Déconnexion à tout moment', 'd' => 'Vous retirez l’accès depuis les réglages de votre assistant, en un clic.'],
        ],
    ],

    'faq' => [
        'title' => 'Questions fréquentes',
        'items' => [
            ['q' => 'L’IA peut-elle modifier ma carte sans que je le sache ?', 'a' => 'Non. Par défaut, l’IA crée uniquement des propositions que vous validez dans votre espace. Si vous activez la validation depuis le chat, elle vous montre chaque changement et ne l’applique que si vous dites oui.'],
            ['q' => 'Quelle offre me faut-il ?', 'a' => 'L’assistant est inclus dans les offres Pro et Plus de Webnu. Il vous faut aussi un compte chez l’assistant que vous utilisez (Claude, ChatGPT ou Gemini), avec sa propre offre.'],
            ['q' => 'Quelles données l’IA voit-elle ?', 'a' => 'Uniquement les cartes de votre compte : rubriques, plats, prix et allergènes. Elle ne voit ni votre mot de passe ni vos données de paiement, et vous pouvez la déconnecter à tout moment depuis l’assistant.'],
            ['q' => 'Est-ce que ça marche avec Gemini ?', 'a' => 'Pour l’instant, Google ne permet de connecter des serveurs personnalisés dans l’app web Gemini qu’aux comptes personnels des États-Unis. Ailleurs, utilisez Claude ou ChatGPT.'],
            ['q' => 'Dois-je installer quelque chose ?', 'a' => 'Non. Vous collez une adresse dans votre assistant, vous vous connectez à Webnu et vous autorisez. Cela prend deux minutes.'],
            ['q' => 'Qu’est-ce que MCP ?', 'a' => 'C’est le protocole ouvert qu’utilisent Claude, ChatGPT et Gemini pour se connecter à d’autres applications. Webnu a son propre serveur MCP : votre assistant peut lire votre carte et vous proposer des changements.'],
        ],
    ],

    'final' => [
        'title' => 'Votre menu digital, prêt aujourd’hui. Votre IA, quand vous voulez.',
        'lead' => 'Prenez votre carte en photo et elle devient digitale, avec allergènes, photos et QR code. Commencez gratuitement ; l’assistant IA est dans Pro et Plus.',
        'cta' => 'Créer ma carte gratuite',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions générales',
        'cookies' => 'Gérer les cookies',
    ],

    'guide' => [
        'url_label' => 'Adresse du connecteur Webnu',
        'copy' => 'Copier',
        'copied' => 'Copié !',
        'official_help' => 'Aide officielle',
        'menus_note' => 'Les noms des menus sont ceux de chaque assistant en décembre 2026 et peuvent changer. Si quelque chose ne correspond pas, écrivez-nous et nous vous aiderons.',
        'claude' => [
            'title' => 'Claude (claude.ai, ordinateur ou mobile)',
            'steps' => [
                'Allez sur <strong>claude.ai</strong> et ouvrez <strong>Personnaliser → Connecteurs</strong>.',
                'Cliquez sur <strong>+</strong> et choisissez <strong>Ajouter un connecteur personnalisé</strong>.',
                'Nom : <strong>Webnu</strong>. URL : collez l’adresse ci-dessus. Cliquez sur <strong>Ajouter</strong>.',
                'Cliquez sur <strong>Connecter</strong> : Webnu s’ouvre, vous vous connectez à votre compte et cliquez sur <strong>Autoriser</strong>.',
                'Dans une conversation, ouvrez le menu <strong>+</strong> → <strong>Connecteurs</strong> et vérifiez que Webnu est activé. Vous pouvez commencer.',
            ],
            'note' => 'Fonctionne avec toutes les offres Claude (un connecteur personnalisé avec l’offre gratuite). Avec Team ou Enterprise, c’est l’administrateur de l’organisation qui l’ajoute.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'Sur <strong>chatgpt.com</strong>, ouvrez <strong>Paramètres → Applications</strong> (sur certains comptes, « Apps et connecteurs ») → <strong>Paramètres avancés</strong> et activez le <strong>Mode développeur</strong>.',
                'Revenez à Applications et cliquez sur <strong>Créer</strong>.',
                'Nom : <strong>Webnu</strong>. URL du serveur MCP : collez l’adresse ci-dessus. Authentification : <strong>OAuth</strong>. Acceptez l’avertissement et cliquez sur <strong>Créer</strong>.',
                'Webnu s’ouvre : connectez-vous et cliquez sur <strong>Autoriser</strong>.',
                'Dans une conversation, choisissez Webnu dans le menu <strong>+</strong>. ChatGPT vous demande de confirmer chaque action qui crée un brouillon.',
            ],
            'note' => 'Le mode développeur dépend de votre offre ChatGPT : OpenAI l’indique pour Business, Enterprise et Edu, et il peut apparaître en bêta sur d’autres offres payantes. Si vous ne le voyez pas, votre offre ne l’a pas encore.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Attention :</strong> aujourd’hui, Google ne permet de connecter des serveurs personnalisés dans l’app web Gemini qu’aux comptes personnels des États-Unis, en anglais. Ailleurs, l’option n’apparaît pas encore. Dès que Google l’ouvrira, voici les étapes.',
            'steps' => [
                'Sur <strong>gemini.google.com</strong> (sur ordinateur), ouvrez <strong>Paramètres → Applications</strong>.',
                'Ajoutez une application personnalisée (serveur MCP) nommée <strong>Webnu</strong> et collez l’adresse ci-dessus.',
                'Connectez-vous à Webnu quand c’est demandé et cliquez sur <strong>Autoriser</strong>.',
            ],
            'note' => 'En attendant, vous pouvez utiliser Claude ou ChatGPT avec le même compte Webnu.',
        ],
    ],
];
