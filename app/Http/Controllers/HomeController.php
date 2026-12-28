<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Diary\DiaryAnalyticsService;
use App\Services\Diary\LookBackService;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class HomeController
{
    public function __construct(
        private DiaryAnalyticsService $diaryAnalyticsService,
        private LookBackService $lookBackService,
    ) {}

    public function __invoke(Request $request): Factory|View
    {
        $user = $request->user();
        $streak = $this->diaryAnalyticsService->streak($user);

        $week = $this->diaryAnalyticsService->week($user);
        $today = $user->localDay();

        return view('home', [
            'entries' => $user->diaries()->latest()->with('tags')->paginate(8),
            'streak' => $streak['current'],
            'todayWritten' => $streak['todayWritten'],
            'week' => $week,
            'todaysEntry' => $user->diaries()->writtenBetween($today, $today)->latest()->first(),
            // Only right after the entry that did it: the first one on the day the goal is met.
            'goalReached' => $request->session()->get('entry_saved') === 'new'
                && $week['written'] === $week['goal']
                && $user->diaries()->writtenBetween($today, $today)->count() === 1,
            'memories' => $this->lookBackService->onThisDay($user),
        ]);
    }
}
