<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Diary;
use App\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Read the full text of up to 10 diary entries by id. Get the ids from search-entries-tool.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ReadEntriesTool extends ReadingTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:10'],
            'ids.*' => ['integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $entries = $user->diaries()->with('tags')->whereKey($validated['ids'])->latest()->get();

        if ($entries->isEmpty()) {
            return Response::error('The diary has no entries with these ids.');
        }

        return Response::structured(['entries' => $entries->map(fn (Diary $diary): array => [
            'id' => $diary->id,
            'date' => $diary->created_at->setTimezone($user->localTimezone())->toDateString(),
            'title' => $diary->title,
            'entry' => $diary->entry,
            'mood' => $diary->mood?->value,
            'tags' => $diary->tags->pluck('name')->all(),
        ])->all()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['ids' => $schema->array()->items($schema->integer())->min(1)->max(10)->required()];
    }
}
