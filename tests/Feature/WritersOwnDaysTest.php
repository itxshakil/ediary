<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Services\Diary\DiaryAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WritersOwnDaysTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_mood_chart_and_stats_use_the_writers_day_like_the_weekly_goal_does(): void
    {
        // 02:30 on Tuesday in Kolkata is still Monday in UTC.
        $this->travelTo('2026-10-19 21:00');
        $user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        Diary::factory()->create(['user_id' => $user->id, 'mood' => 'happy']);
        $service = resolve(DiaryAnalyticsService::class);

        $today = collect($service->moodData($user))->last();
        $this->assertSame(['2026-10-20', 'Happy'], [$today['date'], $today['label']]);

        $stats = $service->stats($user, $user->diaries()->with('tags')->get());
        $this->assertSame(['2026-10-20' => 1], $stats['heatmap_data']);
        $this->assertSame(1, $stats['time_distribution']['night']);
        $this->assertSame(0, $stats['time_distribution']['evening']);

        $this->actingAs($user)->get('/diary/stats')->assertOk()->assertSee('Oct 20, 2026: 1 entry');
    }
}
