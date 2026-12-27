<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Enums\Privacy;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Followers can read followers-only entries, so the writer decides who becomes one.
 */
final class FollowRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $writer;

    private User $reader;

    private Diary $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->writer = User::factory()->create(['username' => 'writer']);
        $this->reader = User::factory()->create(['username' => 'reader']);
        $this->entry = Diary::factory()->create(['user_id' => $this->writer->id, 'title' => 'For followers', 'privacy' => Privacy::Followers]);
    }

    #[Test]
    public function following_waits_for_the_writer(): void
    {
        $this->actingAs($this->reader)->post(route('follow.store', $this->writer))->assertNoContent();

        $this->get(route('diary.public', $this->entry))->assertNotFound();
        $this->get('/user/writer')->assertSee('Requested')->assertDontSee('For followers');
        $this->assertSame(0, $this->writer->profile()->sole()->follower_count);
    }

    #[Test]
    public function an_accepted_follower_finds_the_entries_on_the_profile(): void
    {
        $this->actingAs($this->reader)->post(route('follow.store', $this->writer));

        $this->actingAs($this->writer)->get('/user/writer')->assertSee('Follow requests')->assertSee('@reader');
        $this->get('/home')->assertSee('Follow requests');
        $this->from('/user/writer')->post(route('followers.accept', $this->reader))->assertRedirect('/user/writer');

        $this->actingAs($this->reader)->get('/user/writer')->assertSee('For followers')->assertSee('Following');
        $this->get(route('diary.public', $this->entry))->assertOk();
    }

    #[Test]
    public function a_writer_can_decline_a_request_or_remove_a_follower(): void
    {
        $this->writer->profile->follower()->attach($this->reader, ['accepted_at' => now()]);
        $this->actingAs($this->writer)->get('/user/writer')->assertSee('@reader');

        $this->from('/user/writer')->delete(route('followers.destroy', $this->reader))->assertRedirect('/user/writer');

        $this->assertDatabaseEmpty('profile_user');
        $this->actingAs($this->reader)->get(route('diary.public', $this->entry))->assertNotFound();
    }

    #[Test]
    public function nobody_can_accept_themselves_or_follow_themselves(): void
    {
        $this->actingAs($this->reader)->post(route('follow.store', $this->writer));
        // Accepting only ever touches your own followers.
        $this->post(route('followers.accept', $this->reader))->assertNotFound();
        $this->post(route('follow.store', $this->reader))->assertForbidden();

        $this->get(route('diary.public', $this->entry))->assertNotFound();
    }

    #[Test]
    public function only_the_owner_sees_who_asked(): void
    {
        $this->actingAs($this->reader)->post(route('follow.store', $this->writer));

        $this->actingAs(User::factory()->create())->get('/user/writer')->assertDontSee('Follow requests')->assertDontSee('@reader');
    }

    #[Test]
    public function the_writers_card_links_to_the_page_followers_open(): void
    {
        $this->actingAs($this->writer)->get('/diaries')->assertSeeHtml('href="' . route('diary.public', $this->entry) . '"');
    }
}
