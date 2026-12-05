<?php

// AI assistant page (/en/ai-assistant) and connection guide.
return [
    'meta' => [
        'title' => 'AI for restaurants: update your digital menu by chatting with Claude or ChatGPT | Webnu',
        'description' => 'Connect your Webnu digital menu to Claude, ChatGPT or Gemini and ask for changes in your own words: prices, dishes, allergens or a whole new menu. You approve every change.',
        'breadcrumb' => 'AI assistant',
    ],
    'nav_cta' => 'Create my free menu',
    'switch_label' => 'Language',

    'hero' => [
        'title' => 'AI for your restaurant menu: update it by chatting with your assistant',
        'lead' => 'Connect Webnu to Claude, ChatGPT or Gemini and ask for changes the way you would ask your staff. The AI prepares the change on your digital menu and you approve it with one click.',
        'cta' => 'Create my free menu',
        'secondary' => 'See how to connect it',
        'note' => 'Start free. The AI assistant is included in Pro and Plus.',
        'works_with' => 'Works with',
    ],

    // Sample menu (demo data, not a real customer).
    'demo' => [
        'label' => 'Sample menu',
        'venue' => 'The Corner Bar',
        'you' => 'You',
        'assistant' => 'Your AI',
        'reading' => 'Reading your menu…',
        'pending' => 'Awaiting approval',
        'approved' => 'Approved',
        'accept' => 'Approve',
        'new' => 'New',
        'sections' => [
            'coffee' => 'Coffee',
            'starters' => 'Starters',
            'desserts' => 'Homemade desserts',
        ],
        'items' => [
            'espresso' => 'Espresso',
            'cortado' => 'Cortado',
            'latte' => 'Latte',
            'bravas' => 'Patatas bravas',
            'croquetas' => 'Ham croquettes',
            'cheesecake' => 'Cheesecake',
            'flan' => 'Homemade flan',
        ],
        'step_labels' => ['Prices', 'New dish', 'New section'],
        'allergens' => 'Gluten · Egg · Milk',
        'steps' => [
            ['ask' => 'Raise every coffee by 50 cents.', 'reply' => 'I have prepared 3 price changes in Coffee. Do you approve them?'],
            ['ask' => 'Add ham croquettes to Starters, €8.50, with gluten, egg and milk.', 'reply' => 'New dish ready, allergens included. It just needs your approval.'],
            ['ask' => 'Create a dessert section with cheesecake and flan.', 'reply' => '“Homemade desserts” section with 2 dishes, ready to approve.'],
        ],
    ],

    'story' => [
        'title' => 'You say it. The AI prepares it. You approve it.',
        'lead' => 'This is how each request looks on your menu. Scroll slowly.',
        'caption' => 'Nothing goes live until you approve it: in your dashboard or, if you turn it on, by saying “yes” in the chat.',
    ],

    'how' => [
        'title' => 'How it works',
        'items' => [
            ['t' => 'Connect your AI', 'd' => 'Paste the Webnu address into Claude, ChatGPT or Gemini, sign in with your account and authorize. A couple of minutes, nothing to install.'],
            ['t' => 'Ask in your own words', 'd' => 'Type or dictate what you want to change. The AI reads your menu and prepares the exact change: prices, dishes, allergens, sections or a new menu.'],
            ['t' => 'You approve it', 'd' => 'Every change waits for you in Proposals, in your dashboard. If you prefer, turn on approving from the chat and just say “yes”. Your menu and QR code update instantly.'],
        ],
    ],

    'examples' => [
        'title' => 'Things you can ask',
        'items' => [
            'Raise every coffee by 50 cents.',
            'Add ham croquettes to Starters for €8.50, with gluten, egg and milk.',
            'Create a “Homemade desserts” section with cheesecake and flan.',
            'Build my Christmas menu with these dishes: …',
            'Which dishes have no description?',
            'Set the lunch menu to €14.50.',
        ],
    ],

    'connect' => [
        'title' => 'Connect your AI in two minutes',
        'lead' => 'You need a Webnu account on the Pro or Plus plan and an account with your assistant.',
    ],

    'trust' => [
        'title' => 'Your menu, always under your control',
        'items' => [
            ['t' => 'Nothing without your yes', 'd' => 'The AI never changes anything on its own. You choose: approve each change in your dashboard or say “yes” in the chat.'],
            ['t' => 'Only your menus', 'd' => 'It sees your account’s menus and nothing else. Not your password, not your payment details.'],
            ['t' => 'Disconnect anytime', 'd' => 'Remove access from your assistant’s settings in one click.'],
        ],
    ],

    'faq' => [
        'title' => 'Frequently asked questions',
        'items' => [
            ['q' => 'Can the AI change my menu without me knowing?', 'a' => 'No. By default, the AI only creates proposals that you approve in your dashboard. If you turn on approving from the chat, it shows you every change and only applies it when you say yes.'],
            ['q' => 'Which plan do I need?', 'a' => 'The assistant is included in Webnu’s Pro and Plus plans. You also need an account with the assistant you use (Claude, ChatGPT or Gemini), on its own plan.'],
            ['q' => 'What data does the AI see?', 'a' => 'Only your account’s menus: sections, dishes, prices and allergens. It does not see your password or payment details, and you can disconnect it anytime from the assistant itself.'],
            ['q' => 'Does it work with Gemini?', 'a' => 'For now Google only lets personal accounts in the United States connect custom servers on the Gemini web app. Elsewhere, use Claude or ChatGPT.'],
            ['q' => 'Do I need to install anything?', 'a' => 'No. You paste an address into your assistant, sign in to Webnu and authorize. It takes a couple of minutes.'],
            ['q' => 'What is MCP?', 'a' => 'It is the open protocol Claude, ChatGPT and Gemini use to connect to other apps. Webnu runs its own MCP server, so your assistant can read your menu and propose changes.'],
        ],
    ],

    'final' => [
        'title' => 'Your digital menu, ready today. Your AI, whenever you want.',
        'lead' => 'Snap a photo of your menu and it is digital, with allergens, photos and a QR code. Start free; the AI assistant is in Pro and Plus.',
        'cta' => 'Create my free menu',
    ],

    'footer' => [
        'blog' => 'Blog',
        'privacy' => 'Privacy policy',
        'terms' => 'Terms and conditions',
        'cookies' => 'Manage cookies',
    ],

    'guide' => [
        'url_label' => 'Webnu connector address',
        'copy' => 'Copy',
        'copied' => 'Copied!',
        'official_help' => 'Official help',
        'menus_note' => 'Menu names are those each assistant used in December 2026 and may change. If something does not match, write to us and we will help.',
        'claude' => [
            'title' => 'Claude (claude.ai, desktop or mobile)',
            'steps' => [
                'Go to <strong>claude.ai</strong> and open <strong>Customize → Connectors</strong>.',
                'Press <strong>+</strong> and choose <strong>Add custom connector</strong>.',
                'Name: <strong>Webnu</strong>. URL: paste the address above. Press <strong>Add</strong>.',
                'Press <strong>Connect</strong>: Webnu opens, you sign in with your account and press <strong>Authorize</strong>.',
                'In a chat, open the <strong>+</strong> menu → <strong>Connectors</strong> and check Webnu is on. You can start asking.',
            ],
            'note' => 'Works on every Claude plan (one custom connector on Free). On Team or Enterprise plans, the organization admin adds it.',
        ],
        'chatgpt' => [
            'title' => 'ChatGPT (chatgpt.com)',
            'steps' => [
                'On <strong>chatgpt.com</strong>, open <strong>Settings → Apps</strong> (on some accounts, “Apps & Connectors”) → <strong>Advanced settings</strong> and turn on <strong>Developer mode</strong>.',
                'Go back to Apps and press <strong>Create</strong>.',
                'Name: <strong>Webnu</strong>. MCP server URL: paste the address above. Authentication: <strong>OAuth</strong>. Accept the notice and press <strong>Create</strong>.',
                'Webnu opens: sign in and press <strong>Authorize</strong>.',
                'In a chat, pick Webnu from the <strong>+</strong> menu. ChatGPT asks you to confirm each action that creates a draft.',
            ],
            'note' => 'Developer mode depends on your ChatGPT plan: OpenAI lists it for Business, Enterprise and Edu, and it may appear as a beta on other paid plans. If you do not see it, your plan does not have it yet.',
        ],
        'gemini' => [
            'title' => 'Gemini (gemini.google.com)',
            'warning' => '<strong>Note:</strong> today Google only lets personal accounts in the United States, in English, connect custom servers on the Gemini web app. Elsewhere the option does not show up yet. When Google opens it, these are the steps.',
            'steps' => [
                'On <strong>gemini.google.com</strong> (on a computer), open <strong>Settings → Apps</strong>.',
                'Add a custom app (MCP server) named <strong>Webnu</strong> and paste the address above.',
                'Sign in to Webnu when asked and press <strong>Authorize</strong>.',
            ],
            'note' => 'Meanwhile, you can use Claude or ChatGPT with the same Webnu account.',
        ],
    ],
];
