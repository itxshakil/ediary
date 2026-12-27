<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SyncTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_offline_entry_syncs_with_all_its_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('diary.sync'), [
                'title' => 'Offline exam notes',
                'entry' => 'Written on the train with no signal.',
                'mood' => 'calm',
                'tags' => 'study,exams',
                'privacy' => 'followers',
                'created_at' => '2026-10-17T08:30:00.000Z',
            ])
            ->assertCreated()
            ->assertJsonPath('success', expect: true);

        $diary = Diary::sole();
        $this->assertSame($user->id, $diary->user_id);
        $this->assertSame('Offline exam notes', $diary->title);
        $this->assertSame('Written on the train with no signal.', $diary->entry);
        $this->assertSame(Mood::Calm, $diary->mood);
        $this->assertSame(Privacy::Followers, $diary->privacy);
        $this->assertEqualsCanonicalizing(['study', 'exams'], $diary->tags->pluck('name')->all());
        $this->assertSame('2026-10-17 08:30:00', $diary->created_at->utc()->toDateTimeString());
    }

    #[Test]
    public function a_synced_entry_without_privacy_stays_private(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('diary.sync'), ['entry' => 'Just the text.'])
            ->assertCreated();

        $this->assertSame(Privacy::Private, Diary::sole()->privacy);
    }

    #[Test]
    public function a_synced_entry_is_validated_like_a_normal_entry(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('diary.sync'), ['entry' => ['not' => 'a string'], 'mood' => 'ecstatic'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entry', 'mood']);

        $this->assertSame(0, Diary::count());
    }

    #[Test]
    public function guests_cannot_sync_entries(): void
    {
        $this->postJson(route('diary.sync'), ['entry' => 'Hello'])->assertUnauthorized();
    }

    #[Test]
    public function the_same_offline_entry_sent_twice_is_saved_once(): void
    {
        $user = User::factory()->create();
        $entry = ['entry' => 'On the train', 'tags' => 'travel', 'created_at' => '2026-10-17T08:30:00.000Z'];

        // The page can go away after the server saved the entry but before the browser forgot it.
        $this->actingAs($user)->postJson(route('diary.sync'), $entry)->assertCreated();
        $this->postJson(route('diary.sync'), $entry)->assertCreated();
        $this->assertSame(1, $user->diaries()->count());

        $this->postJson(route('diary.sync'), ['entry' => 'Another thought'] + $entry)->assertCreated();
        $this->assertSame(2, $user->diaries()->count());
    }

    #[Test]
    public function an_entry_is_only_accepted_for_the_person_who_wrote_it(): void
    {
        [$writer, $other] = User::factory()->count(2)->create();

        // On a shared device the background sync can run while someone else is signed in.
        $this->actingAs($other)->postJson(route('diary.sync'), ['entry' => 'Private', 'owner' => (string) $writer->id])->assertConflict();
        $this->assertSame(0, $other->diaries()->count());

        $this->actingAs($writer)->postJson(route('diary.sync'), ['entry' => 'Private', 'owner' => (string) $writer->id])->assertCreated();
        $this->assertSame(1, $writer->diaries()->count());
    }

    #[Test]
    public function waiting_entries_have_a_place_on_the_pages_people_open(): void
    {
        $user = User::factory()->create();
        foreach (['/home', '/diaries', '/offline'] as $page) {
            $this->actingAs($user)->get($page)->assertSeeHtml('data-waiting-entries');
        }
    }
}
