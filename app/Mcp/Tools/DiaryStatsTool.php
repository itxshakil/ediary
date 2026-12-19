<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Services\Diary\DiaryAnalyticsService;
use App\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Get the number of entries, the writing streak in days, progress towards the weekly goal, and how often each mood was recorded.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class DiaryStatsTool extends ReadingTool
{
    public function handle(Request $request, DiaryAnalyticsService $analytics): ResponseFactory
    {
        /** @var User $user */
        $user = $request->user();
        $streak = $analytics->streak($user);
        $week = $analytics->week($user);

        return Response::structured([
            'total_entries' => $user->diaries()->count(),
            'wrote_today' => $streak['todayWritten'],
            'current_streak_days' => $streak['current'],
            'longest_streak_days' => $streak['longest'],
            'weekly_goal_days' => $week['goal'],
            'days_written_this_week' => $week['written'],
            'weeks_in_a_row_goal_met' => $week['streak'],
            'moods' => (object) $user->diaries()->whereNotNull('mood')->toBase()
                ->selectRaw('mood, count(*) as total')->groupBy('mood')->orderByDesc('total')
                ->pluck('total', 'mood')->all(),
        ]);
    }
}
