<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class EntrySearchWordsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_word_must_match_the_title_or_a_tag(): void
    {
        $user = User::factory()->create();
        $write = function (string $title, array $tags = []) use ($user): void {
            Diary::factory()->create(['user_id' => $user->id, 'title' => $title])->syncTags($tags);
        };
        $write('River walk');
        $write('Long walk', ['river']);
        $write('River flood');
        $write('Walk to work');

        $found = fn (string $words): array => $user->diaries()->getQuery()->search($words)->pluck('title')->sort()->values()->all();

        $this->assertSame(['Long walk', 'River walk'], $found('river  walk'));
        $this->assertSame(['Long walk', 'River walk'], $found('walk river'));
        $this->assertCount(4, $found(' '));
    }

    #[Test]
    public function tags_are_stored_one_way_and_found_by_any_of_their_words(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/diaries', ['entry' => 'Out early', 'title' => 'Unrelated', 'tags' => 'Morning  Run, morning-run,WORK'])->assertRedirect('/home');

        $this->assertEqualsCanonicalizing(['morning-run', 'work'], $user->diaries()->sole()->tags->pluck('name')->all());
        $this->assertSame(1, $user->diaries()->getQuery()->search('Morning run')->count());
    }

    #[Test]
    public function a_tag_named_like_a_page_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/diaries', ['entry' => 'Hello', 'tags' => 'share,write'])->assertRedirect('/home');

        $this->assertSame(1, $user->diaries()->count());
    }

    #[Test]
    public function a_tag_made_of_digits_is_a_name_not_another_tags_id(): void
    {
        $diary = Diary::factory()->create(['user_id' => User::factory()->create()->id]);
        $diary->syncTags(['work']);
        $diary->syncTags(['1']);

        $this->assertSame(['1'], $diary->tags()->pluck('name')->all());
    }
}
