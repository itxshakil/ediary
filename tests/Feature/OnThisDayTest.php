<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Services\Diary\LookBackService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class OnThisDayTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function entries_from_this_date_in_past_years_come_back(): void
    {
        $user = $this->writerOn('2026-10-20 12:00');
        $this->write($user, '2025-10-20 09:00', 'A year back');
        $this->write($user, '2023-10-20 09:00', 'Three years back');
        $this->write($user, '2025-10-21 09:00', 'Wrong day');
        $this->write($user, '2026-09-20 09:00', 'Last month');
        Diary::factory()->create(['title' => 'Someone else', 'created_at' => '2025-10-20 09:00', 'user_id' => User::factory()->create()->id]);

        $this->assertSame([['One year ago', 'A year back'], ['3 years ago', 'Three years back']], $this->memories($user));
        $this->actingAs($user)->get('/home')->assertSeeInOrder(['On this day', 'One year ago', 'A year back', '3 years ago']);
    }

    #[Test]
    public function newer_writers_see_last_month_or_last_week_instead(): void
    {
        $user = $this->writerOn('2026-10-20 12:00');
        $this->assertSame([], $this->memories($user));
        $this->actingAs($user)->get('/home')->assertDontSee('On this day');

        $this->write($user, '2026-10-13 09:00', 'Last week');
        $this->assertSame([['One week ago', 'Last week']], $this->memories($user));

        $this->write($user, '2026-09-20 09:00', 'Last month');
        $this->assertSame([['One month ago', 'Last month']], $this->memories($user));
    }

    #[Test]
    public function days_follow_the_writers_timezone(): void
    {
        $user = $this->writerOn('2026-10-20 12:00', 'Asia/Kolkata');
        $this->write($user, '2025-10-19 20:00', 'Already the 20th in Kolkata');
        $this->write($user, '2025-10-20 20:00', 'Already the 21st in Kolkata');

        $this->assertSame([['One year ago', 'Already the 20th in Kolkata']], $this->memories($user));
    }

    #[Test]
    public function an_entry_about_long_ago_does_not_cost_a_query_for_every_year(): void
    {
        $user = $this->writerOn('2026-10-20 12:00');
        $this->write($user, '1901-10-20 08:00', 'Grandmother is born');
        $this->write($user, '2024-10-20 09:00', 'Second that day');
        $this->write($user, '2024-10-20 08:00', 'First that day');
        DB::enableQueryLog();

        $this->assertSame([['2 years ago', 'First that day'], ['2 years ago', 'Second that day'], ['125 years ago', 'Grandmother is born']], $this->memories($user));
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    #[Test]
    public function leap_days_only_match_leap_days(): void
    {
        $user = $this->writerOn('2028-02-29 12:00');
        $this->write($user, '2027-02-28 09:00', 'The day before');
        $this->write($user, '2024-02-29 09:00', 'Last leap day');

        $this->assertSame([['4 years ago', 'Last leap day']], $this->memories($user));
    }

    private function writerOn(string $now, string $timezone = 'UTC'): User
    {
        $this->travelTo(Carbon::parse($now, 'UTC'));

        return User::factory()->create(['timezone' => $timezone]);
    }

    private function write(User $user, string $utc, string $title): void
    {
        Diary::factory()->create(['user_id' => $user->id, 'title' => $title, 'created_at' => Carbon::parse($utc, 'UTC')]);
    }

    /**
     * @return array<int, array{string, string|null}>
     */
    private function memories(User $user): array
    {
        return app(LookBackService::class)->onThisDay($user)
            ->map(fn (array $memory): array => [$memory['label'], $memory['entry']->title])
            ->all();
    }
}
