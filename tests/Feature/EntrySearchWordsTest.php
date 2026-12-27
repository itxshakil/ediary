<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Services\Diary\EntryTextSearch;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class EntrySearchWordsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_word_must_match_the_title_a_tag_or_the_text(): void
    {
        $user = User::factory()->create();
        $write = function (string $title, array $tags = [], string $entry = 'Nothing else.') use ($user): void {
            Diary::factory()->create(['user_id' => $user->id, 'title' => $title, 'entry' => $entry])->syncTags($tags);
        };
        $write('River walk');
        $write('Long walk', ['river']);
        $write('A long day', [], 'We went for a WALK along the river.');
        $write('River flood');
        $write('Walk to work');

        $this->assertSame(['A long day', 'Long walk', 'River walk'], $this->found($user, 'river  walk'));
        $this->assertSame(['A long day', 'Long walk', 'River walk'], $this->found($user, 'walk river'));
        $this->assertCount(5, $this->found($user, ' '));
    }

    #[Test]
    public function tags_are_stored_one_way_and_found_by_any_of_their_words(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/diaries', ['entry' => 'Out early', 'title' => 'Unrelated', 'tags' => 'Morning  Run, morning-run,WORK'])->assertRedirect('/home');

        $this->assertEqualsCanonicalizing(['morning-run', 'work'], $user->diaries()->sole()->tags->pluck('name')->all());
        $this->assertSame(['Unrelated'], $this->found($user, 'Morning run'));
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

    /**
     * @return array<int, string|null>
     */
    private function found(User $user, string $words): array
    {
        $query = $user->diaries()->getQuery();
        new EntryTextSearch()->filter($query, $words);

        return $query->pluck('title')->sort()->values()->all();
    }
}
