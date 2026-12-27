<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Privacy;
use App\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class SearchController
{
    public function show(Request $request): Factory|View|Application
    {
        $users = User::query()->when($request->filled('q'), function (Builder $query) use ($request): void {
            /** @var Builder<User> $query */
            $query->search($request->query('q'));
        }, function (Builder $query): void {
            $query->inRandomOrder()->take(10);
        })->with('profile')
            ->withCount(['diaries as public_entries_count' => fn (Builder $query) => $query->where('privacy', Privacy::Public)])
            ->paginate(12);

        return view('search.show', ['users' => $users]);
    }
}
