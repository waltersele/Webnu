<?php

/*
 * Copy for the emails Webnu sends to its customers (restaurant owners).
 * Same keys in es, en, fr, de, it and ca (checked by MailLocaleTest).
 */
return [
    'date_format' => 'd/m/Y',
    'days' => ':count day|:count days',

    'layout' => [
        'questions' => 'Questions? Write to us at :email.',
        'panel' => 'Go to your dashboard',
        'billing' => 'Billing',
    ],

    'cta' => [
        'go_to_panel' => 'Go to dashboard',
        'complete_menu' => 'Complete my menu',
        'download_qr' => 'Download QR',
        'activate_pro' => 'Activate Pro',
        'reactivate_pro' => 'Reactivate Pro',
        'back_to_pro' => 'Back to Pro',
        'continue_setup' => 'Continue setup',
        'publish_menu' => 'Publish my menu',
        'import_ai' => 'Import with AI',
        'configure_languages' => 'Set up languages',
        'add_videos' => 'Add videos',
        'connect_tv' => 'Connect TV',
    ],

    'subjects' => [
        'welcome' => 'Welcome to Webnu — :days days of Pro for free',
        'lifecycle_welcome' => 'Welcome to Webnu — complete your menu in 10 minutes',
        'carta_inactive' => 'Your menu isn’t visible yet when the QR is scanned',
        'carta_published' => 'Your menu is ready! Download and print your QR',
        'feature_nudge' => 'A Webnu feature you haven’t tried yet',
        'onboarding_reminder' => 'One step left to publish your menu',
        'qr_on_table' => 'Put the QR on your tables or bar to get visits',
        'subscription_started' => 'Subscription activated — thank you for trusting Webnu',
        'trial_ending_tomorrow' => 'Your Webnu trial ends tomorrow',
        'trial_ending_days' => 'Your Webnu trial ends in :days days',
        'trial_expired' => 'Your trial has ended — reactivate Pro in one click',
        'win_back' => 'Shall we start again? Your digital menu is waiting',
        'manual_plan_expiring' => 'Your complimentary Webnu plan ends soon',
        'payment_failed' => 'We couldn’t charge your Webnu subscription',
        'payment_succeeded' => 'Your Webnu subscription receipt',
        'subscription_canceled' => 'Your Webnu subscription has been cancelled',
        'trial_ending' => 'Your free Webnu trial ends soon',
        'qr_code' => 'Your Webnu QR — :company',
        'qr_code_copies' => 'Your Webnu QR — :company (:copies per sheet)',
        'table_reservation' => 'Webnu - Table booking',
    ],

    'welcome' => [
        'title' => 'Welcome to Webnu',
        'heading' => 'Hi :name, welcome to Webnu',
        'intro' => 'Your account is ready. For <strong>:days days</strong> you get <strong>Pro for free</strong>: templates, AI scans, videos and translations as included in the Pro plan.',
        'next_step' => 'The next step is to complete the onboarding and <strong>publish your menu with a QR</strong> (just a few minutes).',
        'cta' => 'Continue onboarding',
        'after_trial' => 'When the trial ends you’ll automatically move to the <strong>Free</strong> plan (your published menu stays online). You can activate Pro or Plus whenever you like from Settings.',
    ],

    'lifecycle' => [
        'welcome' => [
            'title' => 'Welcome to Webnu',
            'heading' => 'Hi',
            'heading_named' => 'Hi, :name',
            'intro' => 'Your Webnu account is ready. In a few minutes you can have your digital menu published and your QR ready to print.',
            'steps' => 'Start with the setup wizard: business name, template, languages and publish.',
            'trial' => 'You have <strong>:days days of Pro trial</strong>, no card required. If you need help, just reply to this email.',
        ],
        'carta_inactive' => [
            'title' => 'Menu not visible',
            'heading' => 'Your menu doesn’t show up yet when scanned',
            'body' => 'If someone scans the QR now, the menu won’t appear because it hasn’t been published yet. Activate it from your dashboard or finish the onboarding.',
        ],
        'carta_published' => [
            'title' => 'Menu published',
            'heading' => 'Your menu is published!',
            'visible' => 'Your menu is now visible online.',
            'visible_named' => '“:company” is now visible online.',
            'body' => 'Download the QR, print it and place it on your tables or bar.',
        ],
        'feature_nudge' => [
            'title' => 'Recommended feature',
            'heading' => 'A feature that can help you',
            'body' => 'There’s a Webnu feature you haven’t used yet that can improve your menu.',
        ],
        'onboarding_reminder' => [
            'title' => 'Continue your menu',
            'heading' => 'Your menu isn’t finished yet',
            'body' => 'You started setting up Webnu but there’s a step left. Pick up where you left off:step — it usually only takes a few minutes.',
            'step' => ' (step :step)',
        ],
        'qr_on_table' => [
            'title' => 'Put the QR on your tables',
            'heading' => 'Your menu has no scans yet',
            'body' => 'Your menu is published, but without the QR on your tables or bar your customers won’t see it. Download the PDF, print it and place it next to your printed menu.',
        ],
        'subscription_started' => [
            'title' => 'Subscription activated',
            'heading' => 'Subscription activated!',
            'body' => 'Thank you for trusting Webnu. You now have full access to your plan’s features.',
            'body_plan' => 'Thank you for trusting Webnu with the :plan plan. You now have full access to your plan’s features.',
        ],
        'trial_ending_soon' => [
            'title' => 'Trial ending',
            'heading_tomorrow' => 'Your trial ends tomorrow',
            'heading_days' => 'Your trial ends in :days days',
            'body' => 'When your trial ends your menu stays live and you can keep editing it for free. With Pro you keep your dish videos, extra languages, the PDF menu, every template, the AI assistant and a menu without Webnu branding.',
        ],
        'trial_expired' => [
            'title' => 'Trial ended',
            'heading' => 'Your Webnu trial has ended',
            'body' => 'Your account has moved to the free plan: your menu is still live and you can keep editing it. Your dish videos have been hidden, not deleted. Reactivate Pro to bring them back, along with extra languages, the PDF menu, every template and the AI assistant.',
        ],
        'win_back' => [
            'title' => 'We miss you',
            'heading' => 'Shall we get your menu up and running again?',
            'body' => 'It has been a few days since your trial ended. Reactivate Pro and your videos are back, along with extra languages, every template and the AI assistant.',
        ],
    ],

    'nudges' => [
        'ia' => [
            'subject' => 'Upload a photo or PDF and fill in your menu with AI',
            'body' => 'Take a photo of your printed menu or upload a PDF: the AI imports dishes, prices and allergens in minutes.',
        ],
        'locales' => [
            'subject' => 'Your menu in the language of your customer’s phone',
            'body' => 'Turn on extra languages and your customers will automatically see the menu in their language.',
        ],
        'videos' => [
            'subject' => 'Dishes with video sell more',
            'body' => 'Add a video or reel to your star dishes: customers see the dish before they order it.',
        ],
        'tvpik' => [
            'subject' => 'Your menu on the TV in your venue',
            'body' => 'With TVPik you show your digital menu on the screen in your venue and it updates itself.',
        ],
        'qr' => [
            'subject' => 'Print the QR and place it on your tables',
            'body' => 'Your menu is published but has no scans yet. Download the QR and print it.',
        ],
    ],

    'subscriptions' => [
        'canceled' => [
            'title' => 'Subscription cancelled',
            'heading' => 'Hi :name, your subscription has been cancelled',
            'registered' => 'We’ve registered the cancellation of your Webnu subscription.',
            'access_until' => 'You’ll keep access until <strong>:date</strong>; after that your account will move to the Free plan.',
            'already_free' => 'Your account is now on the Free plan.',
            'data_kept' => 'We keep all your data, menus and settings. You can reactivate your subscription whenever you like.',
            'cta' => 'Reactivate subscription',
            'feedback' => 'If you cancelled by mistake, or if you can tell us what you were missing, just reply to this email and it will reach us.',
        ],
        'manual_plan_expiring' => [
            'title' => 'Your complimentary plan ends soon',
            'heading' => 'Hi :name, your complimentary plan is about to end',
            'ends_in' => 'The special plan we assigned you on Webnu ends in <strong>:days</strong>.',
            'ends_on' => 'The special plan we assigned you on Webnu ends on <strong>:date</strong>.',
            'ending' => 'The special plan we assigned you on Webnu is about to end.',
            'after' => 'When it ends you’ll go back to your account’s base plan. If you want to keep the premium features active, you can subscribe now.',
            'cta' => 'Subscribe',
            'data_kept' => 'Your menu, products and settings won’t be lost. Only your plan limits change.',
        ],
        'payment_failed' => [
            'title' => 'Payment failed',
            'heading' => 'Hi :name, we couldn’t charge your subscription',
            'declined' => 'We just tried to renew your Webnu subscription and the bank declined the payment.',
            'declined_amount' => 'We just tried to renew your Webnu subscription for <strong>:amount</strong> and the bank declined the payment.',
            'update_card' => 'Please check or update your card to avoid interruptions to your digital menu.',
            'cta' => 'Update payment method',
            'view_invoice' => 'View invoice',
            'pause' => 'If we can’t charge it in the next few days, your subscription will be paused and you’ll temporarily go back to the Free plan. Your data won’t be lost.',
        ],
        'payment_succeeded' => [
            'title' => 'Payment received',
            'heading' => 'Thank you :name, we’ve received your payment',
            'renewed' => 'Your Webnu subscription has been renewed successfully:period.',
            'renewed_amount' => 'Your Webnu subscription has been renewed successfully for <strong>:amount</strong>:period.',
            'nothing_to_do' => 'You don’t need to do anything. Your menu is still live and all your plan’s features remain available.',
            'download_invoice' => 'Download invoice',
            'view_invoices' => 'View invoices',
        ],
        'trial_ending' => [
            'title' => 'Your trial ends soon',
            'heading' => 'Hi :name, your free trial ends soon',
            'ends_in' => 'Your trial period on <strong>Webnu</strong> ends in <strong>:days</strong>.',
            'ends_on' => 'Your trial period on <strong>Webnu</strong> ends on <strong>:date</strong>.',
            'ending' => 'Your trial period on <strong>Webnu</strong> is about to end.',
            'features' => 'If you want to keep using all the features (videos, translations, premium templates, chef’s suggestions…), activate your subscription now from your dashboard.',
            'cta' => 'Activate subscription',
            'free' => 'If you do nothing, your account will keep working on the <strong>Free</strong> plan and we’ll keep all your data.',
        ],
    ],

    'qr' => [
        'title' => 'Your Webnu QR',
        'heading' => 'Your QR is ready',
        'intro' => 'Here is the QR code for <strong>:company</strong> as a PDF, attached to this email.',
        'copies' => 'It includes <strong>:copies copies per sheet</strong>, ready to print.',
        'single' => 'Ready to print on an A4 sheet.',
        'public_menu' => 'Your public menu',
        'tips' => 'Quick tips:',
        'tip_print' => 'Print the QR on matte paper and laminate it for your tables.',
        'tip_share' => 'Share the link on your social media and on Google Maps.',
        'tip_panel' => 'You can generate more copies or change the design from your Webnu dashboard.',
        'footer' => 'You’re receiving this email because you requested the QR from your Webnu dashboard.',
    ],

    'reservation' => [
        'heading' => 'Table booking received via webnu.es',
        'date' => 'Date',
        'name' => 'Name',
        'phone' => 'Phone',
        'email' => 'Email',
        'party_size' => 'Guests',
        'notes' => 'Notes',
        'marketing_opt_out' => 'Does not want emails with news or offers.',
    ],

    'reset' => [
        'subject' => 'Password reset notification',
        'greeting' => 'Hello!',
        'intro' => 'You’re receiving this email because we received a password reset request for your account.',
        'action' => 'Reset password',
        'expire' => 'This password reset link will expire in :count minutes.',
        'no_action' => 'If you didn’t request a password reset, no further action is required.',
    ],

    'notification' => [
        'salutation' => 'Regards',
        'subcopy' => 'If you’re having trouble clicking the “:actionText” button, copy and paste the URL below into your web browser:',
        'rights' => 'All rights reserved.',
    ],
];
