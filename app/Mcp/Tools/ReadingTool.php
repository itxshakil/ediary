<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\ConnectedApp;
use App\Diary;
use App\User;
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

    /**
     * Everything about an entry except its text.
     *
     * @return array<string, mixed>
     */
    protected function summary(Diary $diary, User $user): array
    {
        return [
            'id' => $diary->id,
            'date' => $diary->writtenAt($user->localTimezone())->toDateString(),
            'title' => $diary->title,
            'mood' => $diary->mood?->value,
            'tags' => $diary->tags->pluck('name')->all(),
        ];
    }
}
