<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAppIsConnected;
use App\Mcp\DiaryServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// Apps register themselves here before anyone has signed in, so keep it slow.
Route::middleware('throttle:20,1')->group(function (): void {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', DiaryServer::class)
    ->middleware(['auth:api', 'verified', 'throttle:60,1', EnsureAppIsConnected::class])
    ->name('mcp');
