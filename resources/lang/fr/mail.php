<?php

/*
 * Textes des e-mails que Webnu envoie à ses clients (restaurateurs).
 * Mêmes clés en es, en, fr, de, it et ca (vérifié par MailLocaleTest).
 */
return [
    'date_format' => 'd/m/Y',
    'days' => ':count jour|:count jours',

    'layout' => [
        'questions' => 'Des questions ? Écrivez-nous à :email.',
        'panel' => 'Accéder au tableau de bord',
        'billing' => 'Facturation',
    ],

    'cta' => [
        'go_to_panel' => 'Aller au tableau de bord',
        'complete_menu' => 'Compléter ma carte',
        'download_qr' => 'Télécharger le QR',
        'activate_pro' => 'Activer Pro',
        'reactivate_pro' => 'Réactiver Pro',
        'back_to_pro' => 'Revenir à Pro',
        'continue_setup' => 'Continuer la configuration',
        'publish_menu' => 'Publier ma carte',
        'import_ai' => 'Importer avec l’IA',
        'configure_languages' => 'Configurer les langues',
        'add_videos' => 'Ajouter des vidéos',
        'connect_tv' => 'Connecter la TV',
    ],

    'subjects' => [
        'welcome' => 'Bienvenue sur Webnu — :days jours de Pro offerts',
        'lifecycle_welcome' => 'Bienvenue sur Webnu — complétez votre carte en 10 minutes',
        'carta_inactive' => 'Votre carte n’est pas encore visible lorsqu’on scanne le QR',
        'carta_published' => 'Votre carte est prête ! Téléchargez et imprimez votre QR',
        'feature_nudge' => 'Une fonction de Webnu que vous n’avez pas encore utilisée',
        'onboarding_reminder' => 'Il vous reste une étape pour publier votre carte',
        'qr_on_table' => 'Placez le QR sur vos tables ou au comptoir pour recevoir des visites',
        'subscription_started' => 'Abonnement activé — merci de votre confiance en Webnu',
        'trial_ending_tomorrow' => 'Votre essai Webnu se termine demain',
        'trial_ending_days' => 'Votre essai Webnu se termine dans :days jours',
        'trial_expired' => 'Votre essai est terminé — réactivez Pro en un clic',
        'win_back' => 'On reprend ? Votre carte digitale vous attend',
        'manual_plan_expiring' => 'Votre offre de courtoisie Webnu se termine bientôt',
        'payment_failed' => 'Nous n’avons pas pu prélever votre abonnement Webnu',
        'payment_succeeded' => 'Reçu de votre abonnement Webnu',
        'subscription_canceled' => 'Votre abonnement Webnu a été résilié',
        'trial_ending' => 'Votre essai gratuit Webnu se termine bientôt',
        'qr_code' => 'Votre QR Webnu — :company',
        'qr_code_copies' => 'Votre QR Webnu — :company (:copies par feuille)',
        'table_reservation' => 'Webnu - Réservation de table',
    ],

    'welcome' => [
        'title' => 'Bienvenue sur Webnu',
        'heading' => 'Bonjour :name, bienvenue sur Webnu',
        'intro' => 'Votre compte est prêt. Pendant <strong>:days jours</strong>, vous profitez de <strong>Pro gratuitement</strong> : modèles, scans IA, vidéos et traductions selon l’offre Pro.',
        'next_step' => 'L’étape suivante consiste à terminer l’onboarding et à <strong>publier votre carte avec QR</strong> (quelques minutes).',
        'cta' => 'Continuer l’onboarding',
        'after_trial' => 'À la fin de l’essai, vous passerez automatiquement à l’offre <strong>Free</strong> (votre carte publiée reste en ligne). Vous pouvez activer Pro ou Plus quand vous le souhaitez depuis les Paramètres.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Bienvenue sur Webnu',
            'heading' => 'Bonjour',
            'heading_named' => 'Bonjour :name',
            'intro' => 'Votre compte Webnu est prêt. En quelques minutes, votre carte digitale peut être publiée et votre QR prêt à imprimer.',
            'steps' => 'Commencez par l’assistant : nom de l’établissement, modèle, langues et publication.',
            'trial' => 'Vous disposez de <strong>:days jours d’essai Pro</strong> sans carte bancaire. Si vous avez besoin d’aide, répondez simplement à cet e-mail.',
        ],
        'carta_inactive' => [
            'title' => 'Carte non visible',
            'heading' => 'Votre carte n’apparaît pas encore au scan',
            'body' => 'Si quelqu’un scanne le QR maintenant, la carte n’apparaît pas car elle n’est pas encore publiée. Activez-la depuis le tableau de bord ou terminez l’onboarding.',
        ],
        'carta_published' => [
            'title' => 'Carte publiée',
            'heading' => 'Votre carte est publiée !',
            'visible' => 'Votre carte est désormais visible en ligne.',
            'visible_named' => '« :company » est désormais visible en ligne.',
            'body' => 'Téléchargez le QR, imprimez-le et placez-le sur vos tables ou au comptoir.',
        ],
        'feature_nudge' => [
            'title' => 'Fonction recommandée',
            'heading' => 'Une fonction qui peut vous aider',
            'body' => 'Il existe une fonction de Webnu que vous n’avez pas encore utilisée et qui peut améliorer votre carte.',
        ],
        'onboarding_reminder' => [
            'title' => 'Continuez votre carte',
            'heading' => 'Votre carte n’est pas encore terminée',
            'body' => 'Vous avez commencé à configurer Webnu, mais il vous reste une étape. Reprenez là où vous vous étiez arrêté:step — quelques minutes suffisent généralement.',
            'step' => ' (étape :step)',
        ],
        'qr_on_table' => [
            'title' => 'Placez le QR sur vos tables',
            'heading' => 'Votre carte n’a pas encore été scannée',
            'body' => 'La carte est publiée, mais sans le QR sur vos tables ou au comptoir, vos clients ne la verront pas. Téléchargez le PDF, imprimez-le et placez-le à côté de votre carte papier.',
        ],
        'subscription_started' => [
            'title' => 'Abonnement activé',
            'heading' => 'Abonnement activé !',
            'body' => 'Merci de votre confiance en Webnu. Vous avez désormais accès à toutes les fonctions de votre offre.',
            'body_plan' => 'Merci de votre confiance en Webnu avec l’offre :plan. Vous avez désormais accès à toutes les fonctions de votre offre.',
        ],
        'trial_ending_soon' => [
            'title' => 'Fin de l’essai',
            'heading_tomorrow' => 'Votre essai se termine demain',
            'heading_days' => 'Votre essai se termine dans :days jours',
            'body' => 'À la fin de l\'essai, votre carte reste en ligne et vous pouvez la modifier gratuitement. Avec Pro, vous gardez les vidéos de vos plats, les langues supplémentaires, la carte en PDF, tous les modèles, l\'assistant IA et une carte sans la marque Webnu.',
        ],
        'trial_expired' => [
            'title' => 'Essai terminé',
            'heading' => 'Votre essai Webnu est terminé',
            'body' => 'Votre compte est passé au plan gratuit : votre carte reste en ligne et vous pouvez continuer à la modifier. Les vidéos de vos plats ont été masquées, pas supprimées. Réactivez Pro pour les retrouver, avec les langues supplémentaires, la carte en PDF, tous les modèles et l\'assistant IA.',
        ],
        'win_back' => [
            'title' => 'Vous nous manquez',
            'heading' => 'On remet votre carte en route ?',
            'body' => 'Quelques jours ont passé depuis la fin de votre essai. Réactivez Pro et vos vidéos réapparaissent, avec les langues supplémentaires, tous les modèles et l\'assistant IA.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Envoyez une photo ou un PDF et remplissez votre carte avec l’IA',
            'body' => 'Photographiez votre carte papier ou envoyez un PDF : l’IA importe plats, prix et allergènes en quelques minutes.',
        ],
        'locales' => [
            'subject' => 'Votre carte dans la langue du téléphone de vos clients',
            'body' => 'Activez des langues supplémentaires et vos clients verront automatiquement la carte dans leur langue.',
        ],
        'videos' => [
            'subject' => 'Les plats en vidéo se vendent mieux',
            'body' => 'Ajoutez une vidéo ou un reel à vos plats phares : le client voit le plat avant de le commander.',
        ],
        'tvpik' => [
            'subject' => 'Votre carte sur la TV de votre établissement',
            'body' => 'Avec TVPik, vous affichez votre carte digitale sur l’écran de votre établissement et elle se met à jour toute seule.',
        ],
        'qr' => [
            'subject' => 'Imprimez le QR et placez-le sur vos tables',
            'body' => 'Votre carte est publiée mais n’a pas encore été scannée. Téléchargez le QR et imprimez-le.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Abonnement résilié',
            'heading' => 'Bonjour :name, votre abonnement a été résilié',
            'registered' => 'Nous avons bien enregistré la résiliation de votre abonnement Webnu.',
            'access_until' => 'Votre accès restera actif jusqu’au <strong>:date</strong> ; ensuite, votre compte passera à l’offre Free.',
            'already_free' => 'Votre compte est désormais sur l’offre Free.',
            'data_kept' => 'Nous conservons toutes vos données, cartes et paramètres. Vous pouvez réactiver votre abonnement quand vous le souhaitez.',
            'cta' => 'Réactiver l’abonnement',
            'feedback' => 'Si la résiliation est une erreur, ou si vous pouvez nous dire ce qui vous a manqué, répondez simplement à cet e-mail : votre message nous parviendra.',
        ],
        'manual_plan_expiring' => [
            'title' => 'Votre offre de courtoisie se termine bientôt',
            'heading' => 'Bonjour :name, votre offre de courtoisie arrive à son terme',
            'ends_in' => 'L’offre spéciale que nous vous avons attribuée sur Webnu se termine dans <strong>:days</strong>.',
            'ends_on' => 'L’offre spéciale que nous vous avons attribuée sur Webnu se termine le <strong>:date</strong>.',
            'ending' => 'L’offre spéciale que nous vous avons attribuée sur Webnu arrive à son terme.',
            'after' => 'Une fois terminée, vous reviendrez à l’offre de base de votre compte. Si vous souhaitez garder les fonctions premium actives, vous pouvez souscrire un abonnement dès maintenant.',
            'cta' => 'Souscrire un abonnement',
            'data_kept' => 'Votre carte, vos produits et vos paramètres ne sont pas perdus. Seules les limites de votre offre changent.',
        ],
        'payment_failed' => [
            'title' => 'Échec du paiement',
            'heading' => 'Bonjour :name, nous n’avons pas pu prélever votre abonnement',
            'declined' => 'Nous venons d’essayer de renouveler votre abonnement Webnu et la banque a refusé le paiement.',
            'declined_amount' => 'Nous venons d’essayer de renouveler votre abonnement Webnu pour <strong>:amount</strong> et la banque a refusé le paiement.',
            'update_card' => 'Merci de vérifier ou de mettre à jour votre carte bancaire pour éviter toute interruption de votre carte digitale.',
            'cta' => 'Mettre à jour le moyen de paiement',
            'view_invoice' => 'Voir la facture',
            'pause' => 'Si nous ne parvenons pas à la prélever dans les prochains jours, votre abonnement sera suspendu et vous reviendrez temporairement à l’offre Free. Vos données ne sont pas perdues.',
        ],
        'payment_succeeded' => [
            'title' => 'Paiement reçu',
            'heading' => 'Merci :name, nous avons bien reçu votre paiement',
            'renewed' => 'Votre abonnement Webnu a bien été renouvelé:period.',
            'renewed_amount' => 'Votre abonnement Webnu a bien été renouvelé pour <strong>:amount</strong>:period.',
            'nothing_to_do' => 'Vous n’avez rien à faire. Votre carte reste active et toutes les fonctions de votre offre restent disponibles.',
            'download_invoice' => 'Télécharger la facture',
            'view_invoices' => 'Voir les factures',
        ],
        'trial_ending' => [
            'title' => 'Votre essai se termine bientôt',
            'heading' => 'Bonjour :name, votre essai gratuit se termine bientôt',
            'ends_in' => 'Votre période d’essai sur <strong>Webnu</strong> se termine dans <strong>:days</strong>.',
            'ends_on' => 'Votre période d’essai sur <strong>Webnu</strong> se termine le <strong>:date</strong>.',
            'ending' => 'Votre période d’essai sur <strong>Webnu</strong> arrive à son terme.',
            'features' => 'Si vous souhaitez continuer à utiliser toutes les fonctions (vidéos, traductions, modèles premium, suggestions du chef…), activez votre abonnement dès maintenant depuis le tableau de bord.',
            'cta' => 'Activer l’abonnement',
            'free' => 'Si vous ne faites rien, votre compte continuera de fonctionner avec l’offre <strong>Free</strong> et nous conserverons toutes vos données.',
        ],
    ],

    'qr' => [
        'title' => 'Votre QR Webnu',
        'heading' => 'Votre QR est prêt',
        'intro' => 'Voici le QR code de <strong>:company</strong> en PDF, joint à cet e-mail.',
        'copies' => 'Il contient <strong>:copies exemplaires par feuille</strong>, prêts à imprimer.',
        'single' => 'Prêt à imprimer sur une feuille A4.',
        'public_menu' => 'Votre carte publique',
        'tips' => 'Quelques conseils :',
        'tip_print' => 'Imprimez le QR sur du papier mat et plastifiez-le pour vos tables.',
        'tip_share' => 'Partagez le lien sur vos réseaux sociaux et sur Google Maps.',
        'tip_panel' => 'Vous pouvez générer plus d’exemplaires ou changer le design depuis votre tableau de bord Webnu.',
        'footer' => 'Vous recevez cet e-mail car vous avez demandé l’envoi du QR depuis votre tableau de bord Webnu.',
    ],

    'reservation' => [
        'heading' => 'Réservation de table reçue via webnu.es',
        'date' => 'Date',
        'name' => 'Nom',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'party_size' => 'Personnes',
        'notes' => 'Remarques',
        'marketing_opt_out' => 'Ne souhaite pas recevoir d\'e-mails avec des nouveautés ou des offres.',
    ],

    'reset' => [
        'subject' => 'Réinitialisation de votre mot de passe',
        'greeting' => 'Bonjour !',
        'intro' => 'Vous recevez cet e-mail car nous avons reçu une demande de réinitialisation du mot de passe de votre compte.',
        'action' => 'Réinitialiser le mot de passe',
        'expire' => 'Ce lien de réinitialisation expirera dans :count minutes.',
        'no_action' => 'Si vous n’avez pas demandé de réinitialisation, vous n’avez rien à faire.',
    ],

    'notification' => [
        'salutation' => 'Cordialement',
        'subcopy' => 'Si vous avez du mal à cliquer sur le bouton « :actionText », copiez et collez l’URL ci-dessous dans votre navigateur :',
        'rights' => 'Tous droits réservés.',
    ],
];
