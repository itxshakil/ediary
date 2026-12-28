<?php

declare(strict_types=1);

/*
 * Writing prompts offered on the entry forms ("Need an idea?"). The prompt of the day is picked
 * by the writer's local date, so everyone sees one steady prompt per day and "Another" cycles on.
 * Keep them open-ended, short, and safe to answer privately.
 */
return [
    'daily' => [
        'What made today different from yesterday?',
        'What is one thing I want to remember about today?',
        'What drained my energy today, and what gave some back?',
        'Who made my day better, and have I told them?',
        'What am I avoiding right now, and what is the smallest first step?',
        'Three small things that went well today.',
        "What is on my mind that I haven't said out loud?",
        'What did I learn today, about anything at all?',
        'Where did I feel most like myself today?',
        'What would I tell a friend who had the day I just had?',
        'What am I looking forward to this week?',
        'What is one worry I can put down for tonight?',
        'What surprised me today?',
        'What does a good day look like for me right now?',
        'What am I grateful for that I usually take for granted?',
        "What would I do tomorrow if I weren't afraid of getting it wrong?",
        'How am I sleeping, eating and moving lately? What would help?',
        "What is something I'm proud of that nobody else noticed?",
        'What do I want more of next week, and less of?',
        'If today were a chapter in a book, what would its title be?',
        'What made me laugh lately?',
        'What did I notice on the way today that I usually miss?',
        'Which conversation is still in my head, and why?',
        'What do I need to hear right now?',
        'What felt easier than I expected?',
        'What felt harder than it should have?',
        'If I could do one hour of today again, which one?',
        'What is taking up too much space in my head?',
        'What did my body try to tell me today?',
        'Who do I miss, and what would I tell them?',
        'What was the best thing I ate this week, and who was there?',
        'What have I changed my mind about recently?',
        'Where would I go tomorrow if nothing stood in the way?',
        'What did I do today only for myself?',
        'What small habit is quietly helping me?',
        'What would make tomorrow a little lighter?',
        'What am I pretending not to know?',
        'Which song, book or film is with me right now?',
        'What did I say yes to that I wanted to refuse?',
        'What did someone do for me this week?',
        'What does home smell, sound and feel like today?',
        'What did I believe a year ago that I no longer do?',
        'What am I better at than I was last year?',
        'What is a place I keep going back to in my mind?',
        'What would I like to remember about this season?',
        'What would I thank my past self for?',
        'What do I hope someone notices about me?',
        'What was I doing this time last year?',
        'What is unfinished, and does it need finishing?',
        'What did I do today that scared me a little?',
        'Who did I think of today without telling them?',
        'What would the kindest person I know say about my week?',
        'What is one thing I can stop doing?',
        'What did the weather do to my mood?',
        'What are three sounds I heard today?',
        'What do I want to be asked more often?',
        'Which ordinary moment today was secretly good?',
        "What have I been carrying that isn't mine?",
        'What would I write if nobody could ever read this?',
        'What does enough look like for me?',
    ],

    /*
     * Shapes for an entry, offered next to the ideas. "|" is where the writer starts.
     */
    'starters' => [
        'Three good things' => "1. |\n2. \n3. ",
        'My day in order' => "Morning\n|\n\nAfternoon\n\n\nEvening\n",
        "A letter I won't send" => "Dear |,\n\n",
        'To me, a year from now' => "Right now |\n\nI hope that by the time you read this ",
    ],

    /*
     * One of these may appear when someone pauses mid-entry (nudges.js). The browser picks the group by a
     * few words in the last paragraph; nothing that was written is sent anywhere.
     */
    'nudges' => [
        'feeling' => [
            'What do you think brought that feeling on?',
            'Where in your body do you notice it?',
            'What would help with that right now?',
            'When did you last feel this way?',
        ],
        'people' => [
            'What did you want to say to them?',
            'How did you feel when you were with them?',
            'What do they not know about this?',
        ],
        'future' => [
            'What would the first small step be?',
            'What are you hoping for?',
            'What might get in the way?',
        ],
        'open' => [
            'What happened next?',
            'How did that make you feel?',
            'What do you want to remember about it?',
            'Why does this matter to you?',
            'What did you notice that nobody else did?',
            'What would you do differently?',
        ],
    ],
];
