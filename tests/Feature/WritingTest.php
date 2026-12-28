<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Services\Diary\DiaryAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WritingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // 01:30 on the 24th in Kolkata, still the 23rd in UTC.
        $this->travelTo('2026-12-23 20:00:00');
        $this->user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function an_entry_can_be_about_an_earlier_day(): void
    {
        $this->post('/diaries', ['entry' => 'Yesterday was long.', 'written_on' => '2026-12-22'])
            ->assertRedirect('/home')->assertSessionHas('success', 'Saved under 22 December.');

        $this->assertSame('2026-12-22 01:30', $this->user->diaries()->sole()->writtenAt('Asia/Kolkata')->format('Y-m-d H:i'));
    }

    #[Test]
    public function today_is_the_writers_own_and_the_default(): void
    {
        $this->post('/diaries', ['entry' => 'Now', 'written_on' => '2026-12-24'])->assertSessionHasNoErrors()->assertSessionHas('success', 'Entry saved.');
        $this->post('/diaries', ['entry' => 'Now too', 'written_on' => '']);

        foreach ($this->user->diaries as $diary) {
            $this->assertSame('2026-12-23 20:00:00', $diary->created_at->toDateTimeString());
        }
    }

    #[Test]
    public function the_future_and_nonsense_are_refused(): void
    {
        foreach (['2026-12-25', 'yesterday', '2026-02-31', '0026-12-22'] as $day) {
            $this->post('/diaries', ['entry' => 'Hm', 'written_on' => $day])->assertSessionHasErrors('written_on');
        }

        $this->assertSame(0, $this->user->diaries()->count());
    }

    /**
     * MySQL would save these without an error and lose the day.
     */
    #[Test]
    public function a_day_the_database_cannot_hold_is_refused(): void
    {
        foreach (['1970-01-01', '1965-06-15'] as $day) {
            $this->post('/diaries', ['entry' => 'Long ago', 'written_on' => $day])
                ->assertSessionHasErrors(['written_on' => 'Entries can go back to 2 January 1970 for now.']);
        }

        $this->postJson(route('diary.sync'), ['entry' => 'Long ago', 'created_at' => '1969-12-31T10:00:00Z'])->assertJsonValidationErrors('created_at');
        $this->assertSame(0, $this->user->diaries()->count());

        $this->post('/diaries', ['entry' => 'The first day', 'written_on' => '1970-01-02'])->assertSessionHasNoErrors()->assertSessionHas('success', 'Saved under 2 January 1970.');
        $this->assertSame('1970-01-02', $this->user->diaries()->sole()->writtenAt('Asia/Kolkata')->toDateString());
    }

    #[Test]
    public function writing_about_a_missed_day_repairs_the_streak(): void
    {
        foreach (['2026-12-20 10:00', '2026-12-21 10:00', '2026-12-23 10:00'] as $at) {
            Diary::factory()->create(['user_id' => $this->user->id])->forceFill(['created_at' => $at])->save();
        }
        $streak = fn (): int => app(DiaryAnalyticsService::class)->streak($this->user)['current'];
        $this->assertSame(1, $streak());

        $this->post('/diaries', ['entry' => 'I was travelling.', 'written_on' => '2026-12-22']);

        $this->assertSame(4, $streak());
    }

    #[Test]
    public function an_offline_entry_keeps_its_day_and_is_still_saved_once(): void
    {
        $entry = ['entry' => 'On the train', 'written_on' => '2026-12-21', 'created_at' => '2026-12-23T18:00:00.000Z'];

        $this->postJson(route('diary.sync'), $entry)->assertCreated();
        $this->postJson(route('diary.sync'), $entry)->assertCreated();

        $this->assertSame('2026-12-21 23:30', $this->user->diaries()->sole()->writtenAt('Asia/Kolkata')->format('Y-m-d H:i'));
    }

    #[Test]
    public function todays_entry_can_be_continued(): void
    {
        $yesterday = Diary::factory()->create(['user_id' => $this->user->id]);
        $yesterday->forceFill(['created_at' => '2026-12-22 10:00'])->save();
        $this->get('/home')->assertDontSeeHtml("Add to today's entry");

        $today = Diary::factory()->create(['user_id' => $this->user->id, 'entry' => 'So far']);
        $link = route('diary.edit', ['diary' => $today, 'continue' => 1]);
        $this->get('/home')->assertSeeHtml('href="' . e($link) . '"');

        $this->get($link)->assertOk()->assertSeeHtml('data-continue');
        $this->get(route('diary.edit', $today))->assertDontSeeHtml('data-continue');
    }

    #[Test]
    public function the_form_helps_without_sending_anything(): void
    {
        $this->get(route('diary.create'))
            ->assertSee('Three good things')->assertSee('My day in order')
            ->assertSeeHtml('data-nudges=')->assertSeeHtml('data-focus-toggle')->assertSeeHtml('name="written_on"');

        $this->assertGreaterThanOrEqual(60, count(config('prompts.daily')));
        $this->assertSame(config('prompts.daily'), array_values(array_unique(config('prompts.daily'))));
    }

    /**
     * Browser extensions that check writing send the text to their own servers.
     */
    #[Test]
    public function writing_assistants_are_asked_to_leave_diary_text_alone(): void
    {
        $diary = Diary::factory()->create(['user_id' => $this->user->id]);

        foreach (['/home', '/diaries/create', route('diary.edit', $diary), '/offline'] as $page) {
            $html = (string) $this->get($page)->assertOk()->getContent();
            foreach (['id="title"', 'id="entry"'] as $field) {
                $this->assertMatchesRegularExpression('/<(input|textarea)[^>]*' . $field . '[^>]*data-gramm="false"[^>]*data-enable-grammarly="false"/s', $html, "{$field} on {$page}");
            }
        }
    }
}
