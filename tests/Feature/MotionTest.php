<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Comment;
use App\Diary;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * What the animated pages need from the server.
 */
final class MotionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function entries_and_comments_can_be_deleted_without_leaving_the_page(): void
    {
        $user = User::factory()->create();
        $diary = Diary::factory()->create(['user_id' => $user->id, 'privacy' => 'public']);
        $this->actingAs($user)->post(route('diary.comment', $diary), ['comment' => 'Oops']);

        $this->deleteJson(route('comment.destroy', Comment::sole()))->assertNoContent();
        $this->assertSame(0, $diary->fresh()->comments_count);

        $this->deleteJson(route('diary.destroy', $diary))->assertNoContent()->assertSessionMissing('success');
        $this->assertModelMissing($diary);
    }

    #[Test]
    public function only_the_writers_own_cards_can_be_swiped(): void
    {
        $user = User::factory()->create();
        $diary = Diary::factory()->create(['user_id' => $user->id, 'privacy' => 'public']);

        $this->actingAs($user)->get('/diaries')
            ->assertSeeHtml('data-delete-entry="' . route('diary.destroy', $diary) . '"')
            ->assertSeeHtml('id="delete-entry-dialog"');
        $this->get('/explore')->assertDontSeeHtml('data-delete-entry')->assertDontSeeHtml('delete-entry-dialog');
    }

    #[Test]
    public function reaching_the_weekly_goal_is_celebrated_once(): void
    {
        $this->travelTo('2026-12-23 12:00');
        $user = User::factory()->create(['weekly_goal' => 2, 'timezone' => 'UTC']);
        $write = fn () => $this->actingAs($user)->followingRedirects()->post('/diaries', ['entry' => 'Hello']);

        $write()->assertDontSeeHtml('data-goal-reached');
        $this->travel(1)->days();
        $write()->assertSeeHtml('data-goal-reached');
        // Not on a reload, for a second entry the same day, or for the days after.
        $this->get('/home')->assertDontSeeHtml('data-goal-reached');
        $write()->assertDontSeeHtml('data-goal-reached');
        $this->travel(1)->days();
        $write()->assertDontSeeHtml('data-goal-reached');
    }
}
