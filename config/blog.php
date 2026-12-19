<?php

declare(strict_types=1);

/*
 * Blog post registry, newest first. Routes, the blog index (cards and JSON-LD), related-post links
 * and the sitemap all read from here, so adding a post means one entry plus its view.
 *
 * - view: blade view under resources/views/blogs, also the route name suffix (blogs.{view})
 * - title: short title for cards and the article heading; headline: full page title (defaults to title)
 * - description: card and structured-data summary; meta_description: search snippet (defaults to description)
 * - date: first published; updated: last meaningful revision (sitemap lastmod and dateModified, defaults to date)
 * - listed: false keeps a post out of the index, its structured data and the sitemap while it stays reachable
 */
return [
    // Shown in the author box under each post and as the Article author's profile link.
    'authors' => [
        'Shakil Alam' => [
            'bio' => 'Shakil builds and maintains Ediary, an open-source private diary that works offline. He writes about keeping a journal you will actually stick with.',
            'url' => 'https://github.com/itxshakil',
        ],
    ],

    'posts' => [
        'diary-entry-examples' => [
            'view' => 'diary-entry-examples',
            'title' => 'Diary Entry Examples',
            'headline' => 'Diary Entry Examples: 10 Samples and a Format',
            'description' => 'Ten short sample entries, from a three-sentence day to a hard decision, with what makes each one work.',
            'meta_description' => 'Ten short diary entry examples: a first entry, a bad day, travel, gratitude, a student diary and more, with a simple format and a template to copy.',
            'keywords' => ['diary entry examples', 'diary entry format', 'sample diary entry', 'diary writing examples', 'diary template'],
            'badge' => 'Examples',
            'badge_color' => 'green',
            'author' => 'Shakil Alam',
            'date' => '2026-12-19',
            'minutes' => 5,
            'related' => ['how-to-start-writing-a-diary', 'journaling-prompts-for-students'],
        ],
        'how-to-keep-a-study-journal' => [
            'view' => 'how-to-keep-a-study-journal',
            'title' => 'How to Keep a Study Journal',
            'headline' => 'How to Keep a Study Journal (Simple Template)',
            'description' => 'What to write after each study session, a five-minute template, and how your journal makes revision easier.',
            'meta_description' => 'A study journal helps you remember more and revise faster. Learn what to write after each session, a five-minute template, and how to use it at revision time.',
            'keywords' => ['study journal', 'journal for students', 'study log', 'study journal template', 'reflective journal for students', 'revision tips'],
            'badge' => 'Students',
            'author' => 'Shakil Alam',
            'date' => '2026-10-18',
            'updated' => '2026-10-20',
            'minutes' => 9,
            'related' => ['journaling-prompts-for-students', 'how-to-keep-a-research-journal'],
        ],
        'how-to-keep-a-research-journal' => [
            'view' => 'how-to-keep-a-research-journal',
            'title' => 'How to Keep a Research Journal',
            'headline' => "How to Keep a Research Journal (PhD & Master's)",
            'description' => 'What to write, how often, and how a research journal pays off in your methods chapter and supervisor meetings.',
            'meta_description' => 'A research journal records your decisions, dead ends and ideas as they happen. What to write, how often, and how it helps your thesis and supervision.',
            'keywords' => ['research journal', 'PhD journal', 'reflective research diary', 'research diary template', 'thesis writing', 'PhD reflective journal'],
            'badge' => 'Researchers',
            'author' => 'Shakil Alam',
            'date' => '2026-10-18',
            'updated' => '2026-10-20',
            'minutes' => 10,
            'related' => ['how-to-keep-a-study-journal', 'how-to-choose-a-private-journal-app'],
        ],
        'journaling-prompts-for-students' => [
            'view' => 'journaling-prompts-for-students',
            'title' => '40 Journaling Prompts for Students',
            'description' => 'Prompts for study reflection, exam stress, motivation, friendships, and the end of the semester.',
            'meta_description' => '40 journaling prompts for students: study reflection, exam stress, motivation, friendships, and end-of-semester review. Pick one and write for five minutes.',
            'keywords' => ['journaling prompts for students', 'journal prompts for college students', 'exam stress journal prompts', 'study reflection prompts', 'end of semester reflection'],
            'badge' => 'Prompts',
            'author' => 'Shakil Alam',
            'date' => '2026-10-18',
            'minutes' => 5,
            'related' => ['how-to-keep-a-study-journal', 'these-8-good-things-will-happen-when-you-start-writing-diary'],
        ],
        'how-to-choose-a-private-journal-app' => [
            'view' => 'how-to-choose-a-private-journal-app',
            'title' => 'How to Choose a Private Journal App',
            'headline' => 'How to Choose a Private Journal App: 7 Questions',
            'description' => 'Encryption, data collection, offline access, sharing, and export: what to check before you trust an app with your journal.',
            'meta_description' => "Not every 'private' journal app is private. Seven questions on encryption, data collection, offline access, sharing and export to ask before you write.",
            'keywords' => ['private journal app', 'private online diary', 'encrypted diary', 'offline diary app', 'secure journal', 'end-to-end encrypted journal'],
            'badge' => 'Privacy',
            'author' => 'Shakil Alam',
            'date' => '2026-10-18',
            'minutes' => 7,
            'related' => ['how-to-keep-a-research-journal', 'how-to-start-writing-a-diary'],
        ],
        'goal-setting-for-success' => [
            'view' => 'goal-setting-for-success',
            'title' => '5 Steps to Design the Life You’ve Always Dreamed Of',
            'headline' => 'Goal Setting: 5 Steps to Design the Life You Want',
            'description' => 'Ready to turn your goals into achievements? Learn the best strategies for setting clear, actionable goals that lead to real success.',
            'keywords' => ['Goal Setting', 'Personal Growth', 'Journaling'],
            'badge' => 'Goal Setting',
            'author' => 'Shakil Alam',
            'date' => '2024-12-21',
            'minutes' => 15,
            'related' => ['how-to-start-writing-a-diary', 'these-8-good-things-will-happen-when-you-start-writing-diary'],
        ],
        'these-8-good-things-will-happen-when-you-start-writing-diary' => [
            'view' => 'these-8-good-things',
            'title' => '8 Good Things That Happen When You Start Journaling',
            'description' => 'Eight changes most people notice once journaling becomes a habit, from a quieter head to a record of how far they have come.',
            'meta_description' => '8 benefits of journaling you will notice within weeks: a quieter mind, clearer feelings, better memory, easier decisions and a record of your growth.',
            'keywords' => ['benefits of journaling', 'benefits of writing a diary', 'why keep a diary', 'journaling for mental clarity'],
            'badge' => 'Benefits',
            'badge_color' => 'purple',
            'author' => 'Shakil Alam',
            'date' => '2024-12-21',
            'updated' => '2026-10-20',
            'minutes' => 6,
            'related' => ['how-to-start-writing-a-diary', 'diary-entry-examples'],
        ],
        'how-to-start-writing-a-diary' => [
            'view' => 'how-to-start-writing-a-diary',
            'title' => 'How to Write a Diary: A Beginner’s Guide',
            'headline' => 'How to Write a Diary: Format, Examples, First Entry',
            'description' => 'A simple entry format, ways to start and end an entry, and how to keep a diary going past the first week.',
            'meta_description' => 'How to write a diary entry step by step: a simple format, first lines to copy, how to end an entry, examples, and how to keep the habit going.',
            'keywords' => ['how to start a diary', 'how to start writing a diary', 'how to keep a diary', 'diary for beginners', 'how to write a diary'],
            'badge' => 'Getting Started',
            'badge_color' => 'green',
            'author' => 'Shakil Alam',
            'date' => '2024-12-21',
            'updated' => '2026-12-19',
            'minutes' => 6,
            'related' => ['diary-entry-examples', 'these-8-good-things-will-happen-when-you-start-writing-diary'],
        ],
    ],
];
