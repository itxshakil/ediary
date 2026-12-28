<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Tag;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * SQLite takes any length, so what the columns can't hold has to be refused before it gets there.
 */
final class ValuesThatDoNotFitTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function mysql_refuses_a_value_that_does_not_fit_instead_of_changing_it(): void
    {
        $this->assertTrue(config('database.connections.mysql.strict'));
    }

    #[Test]
    public function a_tag_longer_than_its_column_is_refused(): void
    {
        $user = User::factory()->create();
        $entry = Diary::factory()->create(['user_id' => $user->id]);
        $long = 'home,' . str_repeat('é', 192);
        $this->actingAs($user);

        $this->post('/diaries', ['entry' => 'Text', 'tags' => $long])->assertSessionHasErrors(['tags' => 'A tag can have up to 191 characters.']);
        $this->put("/diaries/{$entry->id}", ['entry' => 'Text', 'tags' => $long])->assertSessionHasErrors('tags');
        $this->postJson(route('diary.sync'), ['entry' => 'Text', 'tags' => $long])->assertJsonValidationErrors('tags');
        $this->assertSame(0, Tag::query()->count());

        $this->post('/diaries', ['entry' => 'Text', 'tags' => 'home,' . str_repeat('é', 191)])->assertSessionHasNoErrors();
        $this->assertSame(2, Tag::query()->count());
    }

    #[Test]
    public function the_address_of_a_tag_fits_even_when_spelling_it_out_makes_it_longer(): void
    {
        // "щ" is "shch" in Latin letters.
        foreach (['', 'а'] as $ending) {
            $tag = Tag::query()->create(['name' => str_repeat('щ', 100) . $ending]);

            $this->assertLessThanOrEqual(255, mb_strlen($tag->slug));
        }
    }
}
