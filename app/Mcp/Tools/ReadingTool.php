<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\ConnectedApp;
use Laravel\Mcp\Server\Tool;

/**
 * A tool that reveals something from the diary. It doesn't exist for apps that may only add entries.
 */
abstract class ReadingTool extends Tool
{
    final public function shouldRegister(): bool
    {
        $app = request()->attributes->get(ConnectedApp::class);

        return $app instanceof ConnectedApp && $app->can_read;
    }
}
