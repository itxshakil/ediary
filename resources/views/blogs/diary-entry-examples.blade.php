@extends('layouts.blog-post')

@php
    // Written for this page as samples; none of them is anyone's real entry.
    $examples = [
        [
            'title' => 'The three-sentence day',
            'entry' => 'Wednesday. Missed the bus, so I walked, and the whole park smelled of cut grass. Work was dull but nobody needed anything from me. Early night.',
            'why' => 'It has one real detail, the grass, and that is what will bring the day back later. Use this when you are tired.',
        ],
        [
            'title' => 'A first diary entry',
            'entry' => "I've bought four notebooks in my life and filled none of them. This time the plan is smaller: a few lines before bed. Today I fixed the kitchen tap with a video and felt far too proud of it. Let's see if I'm back tomorrow.",
            'why' => 'It says why you are starting and then gets on with today. No introduction needed.',
        ],
        [
            'title' => 'A bad day',
            'entry' => "Everything I said in the meeting came out wrong. I went quiet afterwards and let them think I agreed. I'm annoyed with them, but mostly with myself for not asking for a minute to think. Next time: \"Can I come back to you on that this afternoon?\"",
            'why' => 'It moves from what happened to the feeling under it, and ends with one thing to try.',
        ],
        [
            'title' => 'A good day you want to keep',
            'entry' => "Dad taught Mia to ride her bike. He ran behind her holding the saddle long after he'd let go, just in case. She made it to the postbox and shouted as if she'd won a race. He had grass on his knees all through dinner.",
            'why' => 'It never says "I was happy". The details do that work.',
        ],
        [
            'title' => 'Worries before bed',
            'entry' => 'Things going round my head: the rent letter, whether I sounded rude to Ana, the noise the car makes. The letter I can deal with at nine tomorrow. Ana has probably forgotten. The car is a Saturday problem. That already feels like less.',
            'why' => 'It lists each worry and gives it a time or lets it go. A useful shape when you cannot sleep.',
        ],
        [
            'title' => 'A gratitude entry',
            'entry' => 'Three things: the neighbour who took my parcel in, a whole hour with no messages, and the first cold morning of the year. The hour was the best. I want to find another one this week.',
            'why' => 'Small and specific beats "family, health, home", which turns into a list you stop reading.',
        ],
        [
            'title' => 'A hard decision',
            'entry' => "Take the job: more money, new people, I'd stop dreading Mondays. Stay: I like my team and I know how everything works. Reading that back, my reasons to stay are all about being comfortable. I don't think I'm as undecided as I've been telling everyone.",
            'why' => 'Writing both sides down often shows you which one you have already chosen.',
        ],
        [
            'title' => 'A travel diary entry',
            'entry' => "Lisbon, day two. We got lost looking for the viewpoint and found a tiny place selling only sardines and cold beer. The owner drew us a map on a napkin. We never did see the view. I've kept the napkin.",
            'why' => 'It picks one story instead of listing every stop, which is what your photos are for.',
        ],
        [
            'title' => 'A student diary entry',
            'entry' => 'Two hours on statistics and only the last twenty minutes made sense, when I stopped reading and tried a question. So: questions first next time, notes after. Exam in nine days. Nervous, but less than on Sunday.',
            'why' => 'It records what worked as well as how it felt, so it helps with the next session too.',
        ],
        [
            'title' => 'A "Dear Diary" letter',
            'entry' => "Dear Diary, it's been three weeks and I'm sorry, although I know you don't mind. I moved. The new flat echoes because I don't own a rug. I miss hearing Jo in the next room more than I expected to. I'll write properly on Sunday.",
            'why' => 'Writing to someone makes it easier to start again after a gap, without catching up on everything.',
        ],
    ];
@endphp

@section('article')
    <p class="text-xl leading-relaxed font-medium text-gray-600 md:text-2xl dark:text-gray-400">
        The quickest way to learn how a diary entry works is to read a few. Here are ten short samples, what makes each
        one work, and a format you can copy.
    </p>

    <p>
        I wrote these as examples, so the people in them are made up. Borrow the shape of any you like and fill it with
        your own day.
    </p>

    <h2>The format behind most diary entries</h2>
    <p>Nearly every sample below is some mix of the same four parts:</p>
    <ol>
        <li><strong>When:</strong> the date, and the place if it matters.</li>
        <li><strong>What:</strong> one thing that happened.</li>
        <li><strong>Feeling:</strong> how it was, shown or said.</li>
        <li><strong>Next:</strong> a thought, a question or a small plan.</li>
    </ol>
    <p>
        You rarely need all four. For a fuller walk-through, read
        <a href="{{ url('blogs/how-to-start-writing-a-diary') }}">how to write a diary</a>.
    </p>

    <h2>10 diary entry examples</h2>
    @foreach ($examples as $example)
        <h3>{{ $loop->iteration }}. {{ $example['title'] }}</h3>
        <blockquote>{{ $example['entry'] }}</blockquote>
        <p><strong>Why it works:</strong> {{ $example['why'] }}</p>
    @endforeach

    <h2>A template to copy</h2>
    <p>Fill in the gaps and you have an entry:</p>
    <blockquote>
        Today is ... and I'm writing from ... The thing I'll remember is ... It made me feel ... because ... Tomorrow I
        want to ...
    </blockquote>

    <h2>What these entries have in common</h2>
    <ul>
        <li><strong>They are short.</strong> Every one takes a minute or two to write.</li>
        <li><strong>They pick one thing.</strong> A whole day is too big; a moment fits.</li>
        <li><strong>They use details.</strong> A napkin, a postbox, grass on someone's knees.</li>
        <li><strong>They are honest.</strong> That is easier when you know nobody else will read it.</li>
    </ul>
    <p>
        If you'd rather answer a question than start from a blank page, try our
        <a href="{{ url('journal-prompts') }}">journal prompts</a>. Each one opens a new entry with the question already
        filled in.
    </p>
@endsection
