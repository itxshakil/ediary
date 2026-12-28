<x-settings-row
    id="connected-apps"
    icon="link"
    title="Connected apps"
    :value="$apps->isEmpty() ? 'None' : trans_choice('{1} 1 app|[2,*] :count apps', $apps->count())"
    :open="$apps->isNotEmpty()"
>
    <div class="flex items-center gap-1">
        <x-form.label for="mcp-url">Address to add in an AI app</x-form.label>
        <x-tip label="How to connect an AI app">
            In an AI app such as Claude, add a custom connector with this address. It can add entries for you, and reads
            your diary only if you allow it.
            <a href="{{ url('/security') }}#connected-apps" class="underline">What that means for your privacy</a>
        </x-tip>
    </div>
    <input id="mcp-url" type="text" readonly value="{{ route('mcp') }}" class="field font-mono text-sm" />

    @if ($apps->isNotEmpty())
        <ul class="mt-4 space-y-4">
            @foreach ($apps as $app)
                <li class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium break-words">{{ $app->client->name ?? 'Unknown app' }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ $app->can_read ? 'Can add entries and read your diary' : 'Can only add entries' }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ $app->last_used_at ? 'Used ' . $app->last_used_at->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW]) : 'Not used yet' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('connected-apps.update', $app->id) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="can_read" value="{{ $app->can_read ? 0 : 1 }}" />
                            <x-button
                                type="submit"
                                variant="secondary"
                            >{{ $app->can_read ? 'Stop reading' : 'Let it read' }}</x-button>
                        </form>
                        <form method="POST" action="{{ route('connected-apps.destroy', $app->id) }}">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost">Disconnect</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-settings-row>
