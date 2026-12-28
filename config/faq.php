<?php

declare(strict_types=1);

/*
 * Common questions, shown on /faq, in its structured data and, with 'home', on the home page.
 *
 * Every claim here must be true of the app today; when a feature changes, update its answer.
 * - a: inline Markdown, so an answer can link to a page
 */
return [
    'questions' => [
        [
            'q' => 'What is Ediary?',
            'a' => 'Ediary is a **free online diary** that helps you document your life easily. Write from your phone, tablet or laptop, and look back anytime to see how you’ve grown.',
        ],
        [
            'q' => 'Is it really free?',
            'a' => 'Yes. Unlimited entries, no ads and no paid plan.',
            'home' => true,
        ],
        [
            'q' => 'How can I create a diary?',
            'a' => '[Sign up](/register) with your email address and a password, and start writing straight away.',
        ],
        [
            'q' => 'Who can see my entries?',
            'a' => 'Only you. Every entry is private by default, and nobody else can see one unless you choose to share it.',
            'home' => true,
        ],
        [
            'q' => 'How does privacy work?',
            'a' => 'Your entries are **encrypted at rest** with AES-256, so a leaked database or backup does not expose readable entries. We never sell your data or show ads. Our [security page](/security) explains exactly how it works.',
        ],
        [
            'q' => 'Can I write without an internet connection?',
            'a' => 'Yes. Entries you write offline are kept on your device and sync when you are back online.',
            'home' => true,
        ],
        [
            'q' => 'How can I print my entries?',
            'a' => 'Export your entries in [Settings](/settings) and print the file, or print any page from your browser.',
        ],
        [
            'q' => 'Why do I need to give my email address?',
            'a' => 'Your email is used to log in, to recover your password and to send the reminders you ask for.',
            'home' => true,
        ],
        [
            'q' => 'Can I use Ediary with an AI app like Claude?',
            'a' => 'Yes. Add the connector address from your [settings](/settings) to an AI app that supports custom connectors (MCP), and it can add private entries for you. It can only read your diary if you allow that separately, and you can disconnect it at any time. [What that means for your privacy](/security#connected-apps).',
        ],
    ],
];
