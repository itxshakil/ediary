<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actions\Diary\StoreDiaryAction;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Description('Add a private entry to the diary. It cannot be edited or deleted from here, so check the text with the user first.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class AddEntryTool extends Tool
{
    public function handle(Request $request, StoreDiaryAction $action): ResponseFactory
    {
        /** @var User $user */
        $user = $request->user();
        $today = CarbonImmutable::today($user->localTimezone());

        $validated = $request->validate([
            'entry' => ['required', 'string', 'max:50000'],
            'title' => ['nullable', 'string', 'max:255'],
            'mood' => ['nullable', Rule::enum(Mood::class)],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50', 'not_regex:/,/'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:' . $today->toDateString()],
        ], [
            'date.before_or_equal' => "The date can't be in the future. Today is {$today->toDateString()} for this user.",
        ]);

        $day = isset($validated['date']) ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['date'], $user->localTimezone()) : $today;

        $diary = $action->execute($user, [
            'entry' => $validated['entry'],
            'title' => $validated['title'] ?? null,
            'mood' => $validated['mood'] ?? null,
            'tags' => implode(',', $validated['tags'] ?? []),
            // Never the app's choice: sharing is up to the writer, in Ediary.
            'privacy' => Privacy::Private->value,
            // An earlier day has no time of its own, so use the middle of it.
            'created_at' => $day->equalTo($today) ? null : $day->setTime(12, 0)->utc(),
        ]);

        return Response::structured([
            'id' => $diary->id,
            'date' => $day->toDateString(),
            'privacy' => Privacy::Private->value,
            'message' => 'Saved as a private entry.',
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'entry' => $schema->string()->description('The entry, as plain text, in the words the user wants saved.')->required(),
            'title' => $schema->string()->description('Optional short title. Stored unencrypted.'),
            'mood' => $schema->string()->enum(Mood::class)->description('Optional, only if the user said how they feel.'),
            'tags' => $schema->array()->items($schema->string())->description('Optional tags, without commas. Stored unencrypted.'),
            'date' => $schema->string()->description('Optional day the entry is about, as YYYY-MM-DD. Defaults to today.'),
        ];
    }
}
