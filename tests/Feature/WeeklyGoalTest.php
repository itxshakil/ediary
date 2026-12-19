<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Services\Diary\DiaryAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Override;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WeeklyGoalTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // A Wednesday.
        $this->travelTo(Carbon::parse('2026-10-21 12:00', 'UTC'));
    }

    #[Test]
    public function only_days_written_this_week_count_and_gaps_are_fine(): void
    {
        $user = $this->writer(goal: 3, days: ['2026-10-18', '2026-10-19', '2026-10-19', '2026-10-21']);

        $week = app(DiaryAnalyticsService::class)->week($user);

        $this->assertSame(2, $week['written']);
        $this->assertSame([true, false, true, false, false, false, false], array_column($week['days'], 'written'));
        $this->assertSame('Monday', $week['days'][0]['name']);
    }

    #[Test]
    public function an_unfinished_week_does_not_break_the_run_of_weeks(): void
    {
        $user = $this->writer(goal: 2, days: ['2026-10-05', '2026-10-09', '2026-10-13', '2026-10-18', '2026-10-20']);
        $this->assertSame(2, app(DiaryAnalyticsService::class)->week($user)['streak']);

        $this->writeOn($user, '2026-10-21');
        $this->assertSame(3, app(DiaryAnalyticsService::class)->week($user)['streak']);
    }

    #[Test]
    public function weeks_follow_the_writers_timezone(): void
    {
        // Sunday 20:00 UTC is already Monday in Kolkata.
        $user = $this->writer(goal: 1, days: [], timezone: 'Asia/Kolkata');
        $this->writeOn($user, '2026-10-18 20:00');

        $this->assertSame(1, app(DiaryAnalyticsService::class)->week($user)['written']);
    }

    #[Test]
    public function the_goal_can_be_changed_in_settings(): void
    {
        $user = $this->writer(goal: 3, days: []);

        $this->actingAs($user)->get('/settings')->assertSee('Weekly goal');
        $this->actingAs($user)->put('/settings/goal', ['weekly_goal' => 5])->assertRedirect('/settings');
        $this->assertSame(5, $user->fresh()->weekly_goal);

        $this->actingAs($user)->put('/settings/goal', ['weekly_goal' => 8])->assertSessionHasErrors('weekly_goal');
        $this->actingAs($user)->get('/home')->assertSee('0 of 5 days')->assertSee('5 more days to reach your weekly goal');
    }

    /**
     * @param list<string> $days
     */
    private function writer(int $goal, array $days, string $timezone = 'UTC'): User
    {
        $user = User::factory()->create(['timezone' => $timezone, 'weekly_goal' => $goal, 'email_verified_at' => now()]);
        array_walk($days, fn (string $day) => $this->writeOn($user, $day . ' 09:00'));

        return $user;
    }

    private function writeOn(User $user, string $utc): void
    {
        Diary::factory()->create(['user_id' => $user->id, 'created_at' => Carbon::parse($utc, 'UTC')]);
    }
}
