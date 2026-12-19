<?php

declare(strict_types=1);

use App\Support\TagList;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New entries store "Morning Walk" as "morning-walk" (TagList). Older tags follow here, and ones
 * that become the same tag are merged, so their pages and counts aren't split.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $kept = [];

            // Names already written the new way come first, so the others merge into them.
            $tags = DB::table('tags')->whereNull('deleted_at')->orderBy('id')->get(['id', 'name'])
                ->map(fn (object $tag): array => ['id' => $tag->id, 'name' => $tag->name, 'new' => TagList::parse($tag->name)[0] ?? $tag->name])
                ->sortBy(fn (array $tag): int => $tag['name'] === $tag['new'] ? 0 : 1);

            foreach ($tags as ['id' => $id, 'name' => $name, 'new' => $new]) {
                if (isset($kept[$new])) {
                    $this->merge($id, $kept[$new]);

                    continue;
                }

                $kept[$new] = $id;
                if ($name !== $new) {
                    DB::table('tags')->where('id', $id)->update(['name' => $new]);
                }
            }
        });
    }

    private function merge(int $from, int $into): void
    {
        foreach (DB::table('taggables')->where('tag_id', $from)->get() as $link) {
            $alreadyTagged = DB::table('taggables')
                ->where(['tag_id' => $into, 'taggable_id' => $link->taggable_id, 'taggable_type' => $link->taggable_type])
                ->exists();

            $alreadyTagged
                ? DB::table('taggables')->where('id', $link->id)->delete()
                : DB::table('taggables')->where('id', $link->id)->update(['tag_id' => $into]);
        }

        DB::table('tags')->where('id', $from)->delete();
    }
};
