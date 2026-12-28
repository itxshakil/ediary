<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Mood;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * An invented diary for the app's own screenshots (scripts/app-screenshots.mjs).
 */
final class DemoSeeder extends Seeder
{
    private const array ENTRIES = [
        [0, 'Market day', 'Bought too many oranges and a bunch of eucalyptus. The kitchen smells like a holiday.', Mood::Happy, ['home']],
        [1, 'The long way home', 'Took the path along the river instead of the bus. Twenty minutes longer, and worth every one.', Mood::Calm, ['walks']],
        [2, null, 'Called Grandma. She told me the story of the blue bicycle again and I still laughed at the end.', Mood::Happy, ['family']],
        [3, 'Presentation went well', 'My hands stopped shaking after the second slide. Two people asked for the notes afterwards.', Mood::Excited, ['work']],
        [4, 'Rainy and slow', 'Read half a book under a blanket. No plans, no guilt.', Mood::Calm, ['reading']],
        [5, null, 'Tired today. Early night, phone in the other room.', Mood::Tired, ['health']],
        [6, 'Dinner with friends', 'We burned the garlic bread and nobody minded.', Mood::Happy, ['friends']],
        [365, 'New running shoes', 'First run in months. Slow, cold and lovely.', Mood::Excited, ['health']],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo diary does not belong in production.');
        }

        $user = User::create([
            'username' => 'demo-writer',
            'email' => 'demo@example.com',
            'password' => Hash::make('demo-password'),
            'weekly_goal' => 5,
            'timezone' => 'UTC',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->profile->update(['name' => 'Maya Lind']);

        foreach (self::ENTRIES as [$daysAgo, $title, $entry, $mood, $tags]) {
            $this->write($user, $daysAgo, $title, $entry, $mood, $tags);
        }

        // Enough of a past for the year on the stats page; the pattern is fixed, so every run looks the same.
        foreach (range(7, 330) as $daysAgo) {
            if ($daysAgo < 24 || ($daysAgo * 7919) % 100 < 46) {
                $this->write($user, $daysAgo, title: null, entry: 'A few lines about the day.', mood: Mood::cases()[$daysAgo % 5], tags: [['walks', 'home', 'work'][$daysAgo % 3]]);
            }
        }
    }

    /**
     * @param array<int, string> $tags
     */
    private function write(User $user, int $daysAgo, ?string $title, string $entry, Mood $mood, array $tags): void
    {
        $diary = $user->diaries()->create(['title' => $title, 'entry' => $entry, 'mood' => $mood]);
        // Around noon UTC it is the same day nearly everywhere, whatever timezone the pictures are taken in.
        $diary->forceFill(['created_at' => now()->subDays($daysAgo)->setTime($daysAgo === 0 ? 0 : 12, 5, 0)])->save();
        $diary->syncTags($tags);
    }
}
