<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class EntrySearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Thursday evening in UTC, already Friday 18 December in Kolkata.
        Carbon::setTestNow('2026-12-17 20:00:00');
        $this->user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unusableFilters(): array
    {
        return [
            'unknown mood' => [['mood' => 'furious']],
            'unknown range and sort' => [['date_range' => 'decade', 'sort' => 'random']],
            'bad dates' => [['date_range' => 'custom', 'date_from' => 'yesterday', 'date_to' => '2026-99-99']],
            'arrays' => [['q' => ['a'], 'mood' => ['happy'], 'date_range' => ['custom'], 'sort' => ['oldest']]],
            'date arrays' => [['date_range' => 'custom', 'date_from' => ['2030-01-01']]],
        ];
    }

    #[Test]
    public function the_filters_can_be_opened_and_start_closed(): void
    {
        $this->entry('Anything');

        $this->search([])->assertSeeHtml('<details class="search-filters mt-2" >');
        $this->search(['mood' => 'happy'])->assertSeeHtml('<details class="search-filters mt-2" open>');
    }

    #[Test]
    public function entries_can_be_filtered_by_mood_privacy_and_title(): void
    {
        $this->entry('Happy private', ['mood' => Mood::Happy]);
        $this->entry('Sad public', ['mood' => Mood::Sad, 'privacy' => Privacy::Public]);
        $this->entry(title: null, attributes: ['entry' => 'An untitled note', 'mood' => Mood::Happy]);

        $this->search(['mood' => 'happy'])->assertSee('Happy private')->assertSee('An untitled note')->assertDontSee('Sad public');
        $this->search(['privacy' => 'public'])->assertSee('Sad public')->assertDontSee('Happy private');
        $this->search(['mood' => 'happy', 'has_title' => '1'])->assertSee('Happy private')->assertDontSee('An untitled note');
    }

    #[Test]
    public function date_ranges_follow_the_writers_timezone(): void
    {
        $this->entry('After midnight at home', ['created_at' => '2026-12-17 19:00:00']);
        $this->entry('Before midnight at home', ['created_at' => '2026-12-17 18:00:00']);
        $this->entry('Last year', ['created_at' => '2025-12-18 12:00:00']);

        $this->search(['date_range' => 'today'])
            ->assertSee('After midnight at home')->assertDontSee('Before midnight at home');
        $this->search(['date_range' => 'year'])
            ->assertSee('Before midnight at home')->assertDontSee('Last year');
        $this->search(['date_range' => 'custom', 'date_from' => '2026-12-17', 'date_to' => '2026-12-17'])
            ->assertSee('Before midnight at home')->assertDontSee('After midnight at home')->assertDontSee('Last year');
    }

    #[Test]
    public function custom_dates_are_ignored_unless_the_custom_range_is_chosen(): void
    {
        $this->entry('Recent');

        $this->search(['date_range' => '', 'date_to' => '2020-01-01'])->assertSee('Recent');
    }

    #[Test]
    public function results_can_be_sorted(): void
    {
        $this->entry('Older and long', ['created_at' => '2026-12-01 12:00:00', 'entry' => str_repeat('word ', 200)]);
        $this->entry('Newer and short', ['created_at' => '2026-12-10 12:00:00', 'entry' => 'Hi']);

        $this->search([])->assertSeeInOrder(['Newer and short', 'Older and long']);
        $this->search(['sort' => 'oldest'])->assertSeeInOrder(['Older and long', 'Newer and short']);
        $this->search(['sort' => 'longest'])->assertSeeInOrder(['Older and long', 'Newer and short']);
        $this->search(['sort' => 'shortest'])->assertSeeInOrder(['Newer and short', 'Older and long']);
    }

    #[Test]
    public function words_are_found_in_the_text_of_the_writers_own_entries(): void
    {
        $this->entry('Breakfast', ['entry' => 'Fresh Pineapple by the river.', 'mood' => Mood::Happy]);
        $this->entry('Lunch', ['entry' => 'Soup again.']);
        Diary::factory()->create(['user_id' => User::factory()->create()->id, 'title' => 'Not mine', 'entry' => 'Pineapple']);

        $this->search(['q' => 'pineapple'])->assertSee('Breakfast')->assertDontSee('Lunch')->assertDontSee('Not mine');
        // One word from the title, one from the text.
        $this->search(['q' => 'breakfast river'])->assertSee('Breakfast');
        $this->search(['q' => 'pineapple soup'])->assertDontSee('Breakfast')->assertDontSee('Lunch');
        $this->search(['q' => 'pineapple', 'mood' => 'sad'])->assertDontSee('Breakfast');
    }

    #[Test]
    public function found_entries_keep_their_order_and_pages(): void
    {
        foreach (range(1, 8) as $day) {
            $this->entry("Day {$day}", ['entry' => 'river', 'created_at' => "2026-12-0{$day} 12:00:00"]);
        }

        $this->search(['q' => 'river'])->assertSeeInOrder(['Day 8', 'Day 7', 'Day 3'])->assertDontSee('Day 2');
        $this->search(['q' => 'river', 'page' => 2])->assertSeeInOrder(['Day 2', 'Day 1']);
        $this->search(['q' => 'river', 'sort' => 'oldest'])->assertSeeInOrder(['Day 1', 'Day 2']);
    }

    #[Test]
    public function page_links_keep_the_filters(): void
    {
        foreach (range(1, 7) as $number) {
            $this->entry('Entry ' . $number, ['mood' => Mood::Happy]);
        }

        $this->search(['mood' => 'happy'])->assertSeeHtml('mood=happy&amp;page=2');
    }

    /**
     * @param array<string, mixed> $query
     */
    #[Test]
    #[DataProvider('unusableFilters')]
    public function unusable_filters_are_ignored(array $query): void
    {
        $this->entry('Still here');

        $this->search($query)->assertSee('Still here');
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function entry(?string $title, array $attributes = []): void
    {
        // Timestamps aren't fillable, so set them past mass assignment.
        Diary::factory()->make(['title' => $title, ...$attributes])
            ->forceFill(['user_id' => $this->user->id, ...array_intersect_key($attributes, ['created_at' => true])])
            ->save();
    }

    /**
     * @param  array<string, mixed>   $query
     * @return TestResponse<Response>
     */
    private function search(array $query): TestResponse
    {
        return $this->actingAs($this->user)->get(route('diary.search', $query))->assertOk();
    }
}
