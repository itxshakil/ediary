@extends('layouts.blog-post')

@section('article')
    <p class="text-xl leading-relaxed font-medium text-gray-600 md:text-2xl dark:text-gray-400">
        To write a diary entry, put down the date, one thing that happened today, how it made you feel, and one line
        about tomorrow. Three sentences are enough.
    </p>

    <p>
        That is the whole skill. The harder part is still doing it next month. This guide covers both: how to write an
        entry, with a format and examples you can copy, and how to keep going once the first week is over.
    </p>

    <h2>A simple diary entry format</h2>
    <p>A diary has no official rules, but a loose format helps when you are staring at an empty page:</p>
    <ol>
        <li><strong>Date.</strong> Add the time or place if it matters. An app fills the date in for you.</li>
        <li><strong>What happened.</strong> One event, not the whole day.</li>
        <li><strong>How it felt.</strong> Name the feeling and, if you can, the reason.</li>
        <li><strong>What you make of it.</strong> A thought, a question, or something you would do differently.</li>
        <li><strong>One line forward.</strong> What you hope for, dread or plan next.</li>
    </ol>
    <p>Here is that format filled in:</p>
    <blockquote>
        Tuesday 3 March. Presented the budget to the new team and my voice shook for the first minute. I was nervous
        because I wanted them to like me, which had nothing to do with the budget. Nobody seemed to notice. Tomorrow I
        want to ask Priya how she prepares.
    </blockquote>
    <p>
        Skip any part you don't need. For more styles to borrow from, see our
        <a href="{{ url('blogs/diary-entry-examples') }}">diary entry examples</a>.
    </p>

    <h2>How to start a diary entry</h2>
    <p>The first line is the hardest, so reuse one. Any of these will get you moving:</p>
    <ul>
        <li>Today I keep thinking about...</li>
        <li>The best part of today was...</li>
        <li>I didn't expect...</li>
        <li>Right now I'm sitting in...</li>
        <li>Something I haven't told anyone is...</li>
        <li>I'm tired, so this will be short.</li>
    </ul>
    <p>
        "Dear Diary" works too. Some people find it easier to write to someone, and a diary that feels like a letter is
        still a diary.
    </p>

    <h2>How to end a diary entry</h2>
    <p>
        You can simply stop. If you like a proper ending, close with one thing you are grateful for, one question to
        sleep on, or one small plan for tomorrow. A last line like "That's enough for today" is also fine, and it makes
        it easier to put the pen down.
    </p>

    <h2>How to start writing a diary if you never have</h2>
    <p>
        You don't need a special notebook, a theme or a writing style. You need a place to write and a few minutes. A
        paper notebook feels personal and keeps you off screens. An app is always in your pocket, can't be found in a
        drawer, and makes old entries easy to search and read back. Pick whichever you will actually open on a tired
        evening. You can always switch later.
    </p>
    <p>
        For your first entry, don't try to write your life story. Write about today, plus one line about why you are
        starting:
    </p>
    <blockquote>
        Starting a diary because the year is flying past and I can't remember what happened in March. Today: rain, long
        meeting, good soup. Called Mum, she sounded tired. Want to check in on her again this weekend.
    </blockquote>
    <p>That is a complete, useful entry. It takes a minute.</p>

    <h2>What to write when "nothing happened"</h2>
    <p>Something always happened; it just doesn't feel worth writing. Try one of these:</p>
    <ul>
        <li><strong>One moment.</strong> The best or worst five minutes of the day, in detail.</li>
        <li><strong>One feeling.</strong> Name it, then ask where it came from.</li>
        <li><strong>One person.</strong> Someone you talked to, thought about or miss.</li>
        <li><strong>One thing on your mind.</strong> A worry, an idea, a decision you're circling.</li>
        <li><strong>One thing you noticed.</strong> Something you saw, heard, read or tasted.</li>
    </ul>
    <p>
        If you want ready-made questions, browse our <a href="{{ url('journal-prompts') }}">journal prompts</a>; the
        <a href="{{ url('journal-prompts/evening-reflection') }}">evening reflection prompts</a> are a good place to
        start.
    </p>

    <h2>How to make it a habit</h2>
    <h3>Make it too small to skip</h3>
    <p>
        The most common mistake is aiming too high: an hour a day, a page every night. That works until the first bad
        week. Instead, set a minimum so low it feels silly, such as <strong>two minutes or three sentences</strong>. On
        good days you will write more anyway. On bad days the minimum keeps the habit alive.
    </p>

    <h3>Attach it to something you already do</h3>
    <p>
        "I'll write when I have time" rarely happens. "I'll write after I brush my teeth" usually does. Tie your diary
        to an existing moment:
    </p>
    <ul>
        <li>with your first coffee or tea in the morning,</li>
        <li>on the commute home, if you don't drive,</li>
        <li>straight after dinner, before the evening disappears,</li>
        <li>in bed, before you put your phone away.</li>
    </ul>
    <p>
        Morning entries tend to be about intentions; evening entries tend to be about what happened. Neither is better.
        Choose the one that fits your day and stick to it for two weeks before judging.
    </p>

    <h3>Expect to miss days</h3>
    <p>
        Missing a day isn't failing. Missing a day and deciding the diary is over is. When you come back, don't try to
        catch up on everything you missed. Write today's entry, maybe add one line like "busy week, more soon", and
        carry on.
    </p>

    <h2>Tips for better diary writing</h2>
    <ul>
        <li>
            <strong>Be specific.</strong> "Lunch with Sam, he laughed so hard he cried" will mean more in five years
            than "nice lunch".
        </li>
        <li>
            <strong>Write the why.</strong> "I was angry" is a note. "I was angry because I had already said yes" tells
            you something.
        </li>
        <li>
            <strong>Don't edit.</strong> Messy sentences, half-thoughts and unfair opinions are all fine. Nobody is
            marking it.
        </li>
        <li>
            <strong>Keep it private.</strong> You will write more honestly if you trust that nobody else will read it.
            If you use an app, check how it protects your entries; here is
            <a href="{{ url('security') }}">how Ediary handles privacy</a>.
        </li>
        <li>
            <strong>Read it back.</strong> Once a month, read your last few weeks. You'll notice what you couldn't see
            day to day: which weeks drained you, which people lifted you, what kept coming up.
        </li>
    </ul>

    <h2>Common questions</h2>
    <h3>How long should a diary entry be?</h3>
    <p>As long as it takes to say what's on your mind. Three sentences is a fine daily minimum.</p>

    <h3>Should I write every day?</h3>
    <p>Aim for most days. A few entries a week that you enjoy will last longer than a daily rule you resent.</p>

    <h3>Is writing a diary good for you?</h3>
    <p>
        Many people find it helps them think more clearly and remember more. We cover what tends to change in
        <a href="{{ url('blogs/these-8-good-things-will-happen-when-you-start-writing-diary') }}"
            >8 good things that happen when you start journaling</a
        >.
    </p>

    <h3>What is the difference between a diary and a journal?</h3>
    <p>
        Very little in practice. A diary usually follows your days; a journal often follows a subject, such as your
        studies, your moods or a project. You can mix both in one place.
    </p>

    <h3>Is it better to type or write by hand?</h3>
    <p>
        Whichever you'll keep doing. If typing feels slow on a phone, try
        <a href="{{ url('voice-journal') }}">dictating your entry</a> instead.
    </p>
@endsection
