<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Illuminate\Support\Arr;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Get three writing prompts for when the user wants to write but does not know where to start.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class JournalPromptTool extends Tool
{
    public function handle(): ResponseFactory
    {
        return Response::structured(['prompts' => array_values(Arr::random(config('prompts.daily'), 3))]);
    }
}
