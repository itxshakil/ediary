<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class WeeklyGoalController
{
    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['weekly_goal' => ['required', 'integer', 'between:1,7']]));

        return redirect('/settings')->with('success', 'Weekly goal saved.');
    }
}
