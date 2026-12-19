<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Diary;
use App\Enums\Mood;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List diary entries, newest first, by words in the title, exact tag, mood or date. The entry text is encrypted and cannot be searched: find likely entries here, then use read-entries-tool.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class SearchEntriesTool extends ReadingTool
{
    private const int MOST = 50;

    public function handle(Request $request): ResponseFactory
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'mood' => ['nullable', Rule::enum(Mood::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'limit' => ['nullable', 'integer', 'between:1,' . self::MOST],
        ]);

        /** @var User $user */
        $user = $request->user();
        $timezone = $user->localTimezone();
        $day = fn (string $key): ?CarbonImmutable => isset($validated[$key])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated[$key], $timezone)
            : null;

        $query = $user->diaries()->getQuery()
            ->search($validated['query'] ?? null)
            ->when($validated['mood'] ?? null, fn (Builder $query, string $mood) => $query->where('mood', $mood))
            ->when($day('from'), fn (Builder $query, CarbonImmutable $from) => $query->where('created_at', '>=', $from->utc()))
            ->when($day('to'), fn (Builder $query, CarbonImmutable $to) => $query->where('created_at', '<', $to->addDay()->utc()));

        return Response::structured([
            'total' => (clone $query)->count(),
            'entries' => $query->with('tags')->latest()->limit((int) ($validated['limit'] ?? 10))->get()
                ->map(fn (Diary $diary): array => [
                    'id' => $diary->id,
                    'date' => $diary->created_at->setTimezone($timezone)->toDateString(),
                    'title' => $diary->title,
                    'mood' => $diary->mood?->value,
                    'tags' => $diary->tags->pluck('name')->all(),
                ])->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words that must each be in the title or be a tag.'),
            'mood' => $schema->string()->enum(Mood::class),
            'from' => $schema->string()->description('First day, as YYYY-MM-DD.'),
            'to' => $schema->string()->description('Last day, as YYYY-MM-DD.'),
            'limit' => $schema->integer()->min(1)->max(self::MOST)->default(10),
        ];
    }
}
