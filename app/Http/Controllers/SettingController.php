<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class SettingController
{
    public function __invoke(Request $request): Factory|View|Application
    {
        return view('settings.index', [
            'apps' => $request->user()->connectedApps()->with('client')->latest()->get(),
        ]);
    }
}
