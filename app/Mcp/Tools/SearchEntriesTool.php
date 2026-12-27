<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Diary;
use App\Enums\Mood;
use App\Services\Diary\EntryTextSearch;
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

#[Description('List diary entries, newest first, by words in the title, tags or text, mood or date. Find entries here, then use read-entries-tool for their text.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class SearchEntriesTool extends ReadingTool
{
    private const int MOST = 50;

    public function handle(Request $request, EntryTextSearch $textSearch): ResponseFactory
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
        $day = fn (string $key): ?CarbonImmutable => isset($validated[$key]) ? $user->localDay($validated[$key]) : null;

        $query = $user->diaries()->getQuery()
            ->when($validated['mood'] ?? null, fn (Builder $query, string $mood) => $query->where('mood', $mood))
            ->writtenBetween($day('from'), $day('to'));
        $textSearch->filter($query, $validated['query'] ?? null);

        return Response::structured([
            'total' => (clone $query)->count(),
            'entries' => $query
                // Without the entry text, which can be long and isn't shown here.
                ->select(['id', 'title', 'mood', 'created_at'])
                ->with('tags')
                ->latest()
                ->limit((int) ($validated['limit'] ?? 10))
                ->get()
                ->map(fn (Diary $diary): array => $this->summary($diary, $user))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words that must each be in the title, a tag or the text.'),
            'mood' => $schema->string()->enum(Mood::class),
            'from' => $schema->string()->description('First day, as YYYY-MM-DD.'),
            'to' => $schema->string()->description('Last day, as YYYY-MM-DD.'),
            'limit' => $schema->integer()->min(1)->max(self::MOST)->default(10),
        ];
    }
}
