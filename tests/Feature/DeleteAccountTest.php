<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Mail\AccountDeleted;
use App\Tag;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        $this->user = User::factory()->create(['email' => 'leaving@example.com', 'password' => Hash::make('my-password')]);
    }

    #[Test]
    public function the_page_offers_a_copy_first_even_before_the_email_is_verified(): void
    {
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->user)->get(route('account.delete'))->assertOk()
            ->assertSeeHtml('href="' . e(route('diary.export', ['format' => 'csv'])) . '"')
            ->assertSee('Delete my account');
    }

    #[Test]
    public function it_takes_the_password(): void
    {
        $this->actingAs($this->user)->delete(route('account.destroy'), ['password' => 'wrong'])->assertSessionHasErrors('password');

        $this->assertModelExists($this->user);
        $this->assertAuthenticated();
    }

    #[Test]
    public function everything_the_person_wrote_or_did_is_gone(): void
    {
        $friend = User::factory()->create();
        $theirs = Diary::factory()->create(['user_id' => $friend->id, 'privacy' => 'public']);
        $theirs->syncTags(['shared']);

        $mine = Diary::factory()->create(['user_id' => $this->user->id, 'privacy' => 'public']);
        $mine->syncTags(['shared', 'only-mine']);

        $this->actingAs($this->user);
        $this->postJson(route('diary.like', $theirs));
        $this->post(route('diary.comment', $theirs), ['comment' => 'My words']);
        $this->user->profile->follower()->attach($friend, ['accepted_at' => now()]);
        $friend->profile->follower()->attach($this->user, ['accepted_at' => now()]);
        Storage::disk('public')->put('images/me.png', 'photo');
        $this->user->profile->update(['image' => 'images/me.png']);
        $client = (string) Str::uuid();
        $this->user->connectedApps()->create(['client_id' => $client, 'can_read' => true]);
        DB::table('oauth_access_tokens')->insert(['id' => 'token', 'user_id' => $this->user->id, 'client_id' => $client, 'revoked' => false]);
        DB::table('oauth_refresh_tokens')->insert(['id' => 'refresh', 'access_token_id' => 'token', 'revoked' => false]);
        DB::table('password_resets')->insert(['email' => 'leaving@example.com', 'token' => 'x', 'created_at' => now()]);

        $this->delete(route('account.destroy'), ['password' => 'my-password'])
            ->assertRedirect('/')->assertSessionHas('account_deleted', $this->user->id);

        $this->assertGuest();
        $this->assertModelMissing($this->user);
        $this->assertModelMissing($mine);
        foreach (['likes', 'comments', 'profile_user', 'connected_apps', 'oauth_access_tokens', 'oauth_refresh_tokens', 'password_resets'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertDatabaseMissing('profiles', ['user_id' => $this->user->id]);
        Storage::disk('public')->assertMissing('images/me.png');

        // Tags are shared: only the ones nobody else uses go.
        $this->assertSame(['shared'], Tag::query()->pluck('name')->all());
        $this->assertSame(1, DB::table('taggables')->count());

        $this->assertModelExists($friend);
        $this->assertSame([0, 0], [$theirs->fresh()->likes_count, $theirs->fresh()->comments_count]);
        Mail::assertSent(AccountDeleted::class, fn (AccountDeleted $mail): bool => $mail->hasTo('leaving@example.com'));
    }

    #[Test]
    public function the_next_page_tells_the_browser_whose_text_to_forget(): void
    {
        $this->actingAs($this->user)->followingRedirects()->delete(route('account.destroy'), ['password' => 'my-password'])
            ->assertOk()->assertSeeHtml('data-account-deleted="' . $this->user->id . '"')->assertSee('Your account was deleted.');
    }

    #[Test]
    public function settings_leads_there(): void
    {
        $this->actingAs($this->user)->get('/settings')->assertSeeHtml('href="' . route('account.delete') . '"');
        $this->app['auth']->forgetGuards();
        $this->get('/security')->assertSee('delete your account in Settings');
    }
}
