<x-card id="connected-apps">
    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Connected apps</h2>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
        Let an AI app such as Claude add entries for you. In the app, add a custom connector with this address. You
        choose whether it may also read your diary.
        <a href="{{ url('/security') }}#connected-apps" class="text-primary-600 dark:text-primary-400 underline"
            >What that means for your privacy</a>
    </p>

    <label for="mcp-url" class="sr-only">Connector address</label>
    <input id="mcp-url" type="text" readonly value="{{ route('mcp') }}" class="field mt-4 font-mono text-sm" />

    @if ($apps->isNotEmpty())
        <ul class="mt-6 divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($apps as $app)
                <li class="flex flex-wrap items-center justify-between gap-3 py-4 last:pb-0">
                    <div class="min-w-0">
                        <p class="font-medium break-words text-gray-900 dark:text-white">
                            {{ $app->client->name ?? 'Unknown app' }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $app->can_read ? 'Can add entries and read your diary' : 'Can only add entries' }} · {{ $app->last_used_at ? 'used ' . $app->last_used_at->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW]) : 'not used yet' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('connected-apps.update', $app->id) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="can_read" value="{{ $app->can_read ? 0 : 1 }}" />
                            <x-button
                                type="submit"
                                size="sm"
                                variant="secondary"
                            >{{ $app->can_read ? 'Stop reading' : 'Let it read' }}</x-button>
                        </form>
                        <form method="POST" action="{{ route('connected-apps.destroy', $app->id) }}">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" size="sm" variant="ghost">Disconnect</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Changing your password disconnects every app.</p>
    @endif
</x-card>
