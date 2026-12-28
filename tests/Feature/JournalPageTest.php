<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class JournalPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    #[Test]
    public function entries_follow_straight_after_a_form_that_starts_small(): void
    {
        $this->entry(['title' => 'Monday notes']);

        $this->actingAs($this->user)->get('/home')
            ->assertSeeHtmlInOrder(['data-composer', 'Save entry', 'Monday notes', '</main>'])
            ->assertDontSee('Publish')
            ->assertDontSee('Mood this week');
    }

    #[Test]
    public function every_place_to_write_has_the_same_fields_and_button(): void
    {
        $this->actingAs($this->user);
        foreach (['/home', '/diaries/create', '/offline'] as $page) {
            $html = (string) $this->get($page)->assertOk()->assertSee('Save entry')->getContent();
            foreach (['title', 'entry', 'mood', 'tags', 'privacy', 'allow_comments'] as $field) {
                $this->assertStringContainsString('name="' . $field . '"', $html, "{$field} on {$page}");
            }
            $this->assertSame(1, mb_substr_count($html, 'name="entry"'), $page);
        }
    }

    #[Test]
    public function editing_starts_from_what_was_saved(): void
    {
        $diary = $this->entry(['title' => 'Hike', 'mood' => 'calm', 'privacy' => 'public', 'allow_comments' => false]);
        $diary->syncTags(['travel', 'family']);

        $html = (string) $this->actingAs($this->user)->get(route('diary.edit', $diary))->assertSee('Save changes')->getContent();

        $this->assertMatchesRegularExpression('/value="calm"[^>]*checked/s', $html);
        $this->assertMatchesRegularExpression('/value="public"[^>]*(checked|selected)/s', $html);
        $this->assertMatchesRegularExpression('/name="tags"[^>]*value="(travel, family|family, travel)"/s', $html);
        $this->assertDoesNotMatchRegularExpression('/type="checkbox"[^>]*name="allow_comments"[^>]*checked/s', $html);
    }

    #[Test]
    public function what_was_typed_survives_a_failed_save(): void
    {
        $this->actingAs($this->user)->from('/home')->followingRedirects()
            ->post('/diaries', ['entry' => '', 'title' => 'Kept title', 'tags' => 'kept-tag', 'mood' => 'sad'])
            ->assertSee('Kept title')->assertSee('kept-tag')->assertSeeHtml('data-open')->assertSeeHtml('role="alert"');
    }

    #[Test]
    public function searching_happens_on_the_entries_page(): void
    {
        $this->entry(['title' => 'Monday notes']);

        $this->actingAs($this->user)->get('/diaries')->assertSeeHtml('action="' . route('diary.search') . '"');
        $this->get(route('diary.search', ['q' => 'monday']))->assertSee('Monday notes')->assertSeeHtml('href="' . url('/diaries') . '"');
    }

    #[Test]
    public function moods_are_charted_on_the_stats_page_without_inventing_missing_days(): void
    {
        $this->entry(['mood' => 'happy']);

        $html = (string) $this->actingAs($this->user)->get('/diary/stats')->assertSee('Mood this week')->getContent();

        $this->assertSame(1, mb_substr_count($html, 'data-mood-mark'));
    }

    #[Test]
    public function a_card_shows_privacy_only_when_others_can_read_it(): void
    {
        $this->entry(['title' => 'Mine alone']);
        $this->actingAs($this->user)->get('/diaries')->assertDontSeeHtml('diary-card-privacy');

        $this->entry(['title' => 'For all', 'privacy' => 'public']);
        $this->get('/diaries')->assertSeeHtml('diary-card-privacy');
    }

    #[Test]
    public function settings_are_grouped(): void
    {
        $this->actingAs($this->user)->get('/settings')->assertSeeInOrder(['Account', 'Writing', 'Privacy', 'Apps']);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function entry(array $attributes): Diary
    {
        return Diary::factory()->create(['user_id' => $this->user->id, ...$attributes]);
    }
}
