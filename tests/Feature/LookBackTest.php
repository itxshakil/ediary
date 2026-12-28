<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LookBackTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_browser_gets_only_the_writers_own_last_thirty_days(): void
    {
        $this->travelTo('2026-10-20 20:00');
        $user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        $this->write($user, 'Newest', 0);
        $this->write($user, 'Older', 29);
        $this->write($user, 'Too old', 31);
        $this->write(User::factory()->create(), 'Someone else', 1);

        $response = $this->actingAs($user)->getJson('/diary/recent')->assertOk();

        $this->assertSame(['Newest', 'Older'], $response->json('entries.*.title'));
        // 20:00 UTC is already the next day in Kolkata.
        $this->assertSame(['date' => 'Wednesday 21 October', 'title' => 'Newest', 'entry' => 'About Newest'], $response->json('entries.0'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    #[Test]
    public function guests_get_nothing(): void
    {
        $this->getJson('/diary/recent')->assertUnauthorized();
    }

    #[Test]
    public function the_card_needs_three_recent_entries(): void
    {
        $user = User::factory()->create();
        $this->write($user, 'One', 1);
        $this->write($user, 'Two', 2);
        $this->actingAs($user)->get('/diary/stats')->assertDontSeeHtml('data-look-back');

        $this->write($user, 'Three', 3);
        $this->actingAs($user)->get('/diary/stats')->assertSeeHtml('data-look-back');
    }

    private function write(User $user, string $title, int $daysAgo): void
    {
        Diary::factory()->create([
            'user_id' => $user->id,
            'title' => $title,
            'entry' => "About {$title}",
            'created_at' => now()->subDays($daysAgo),
        ]);
    }
}
