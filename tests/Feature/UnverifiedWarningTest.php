<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Mail\UnverifiedAccount;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UnverifiedWarningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-28 05:00');
    }

    /**
     * @return array<string, array{callable(User): void}>
     */
    public static function signsOfUse(): array
    {
        $entry = static fn (): Diary => Diary::factory()->create(['user_id' => User::factory()->create()->id]);

        return [
            'an entry' => [static fn (User $user) => Diary::factory()->create(['user_id' => $user->id])],
            'a like' => [static fn (User $user) => $user->likes()->create(['diary_id' => $entry()->id])],
            'a bookmark' => [static fn (User $user) => $user->bookmarks()->create(['diary_id' => $entry()->id])],
            'a comment' => [static fn (User $user) => $user->comments()->create(['diary_id' => $entry()->id, 'comment' => 'Hi'])],
            'a request to follow someone' => [static fn (User $user) => DB::table('profile_user')->insert(['user_id' => $user->id, 'profile_id' => User::factory()->create()->profile->id])],
            'a follower' => [static fn (User $user) => DB::table('profile_user')->insert(['user_id' => User::factory()->create()->id, 'profile_id' => $user->profile->id])],
            'a passkey' => [static fn (User $user) => DB::table('passkeys')->insert(['user_id' => $user->id, 'name' => 'Phone', 'credential_id' => 'x', 'credential' => '{}'])],
        ];
    }

    #[Test]
    public function an_old_unused_account_is_warned_once_and_never_deleted(): void
    {
        $user = $this->unverified();

        $this->artisan('accounts:warn-unverified')->assertSuccessful();
        $this->travel(2)->years();
        $this->artisan('accounts:warn-unverified')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(UnverifiedAccount::class, fn (UnverifiedAccount $mail): bool => $mail->hasTo($user->email));
        $this->assertModelExists($user);
    }

    #[Test]
    public function verified_and_newer_accounts_are_left_alone(): void
    {
        $this->unverified(['email_verified_at' => now()]);
        $this->unverified(['created_at' => now()->subMonths(10)]);

        $this->artisan('accounts:warn-unverified');

        Mail::assertNothingQueued();
    }

    /**
     * @param callable(User): void $use
     */
    #[Test]
    #[DataProvider('signsOfUse')]
    public function an_account_someone_used_is_left_alone(callable $use): void
    {
        $use($this->unverified());

        $this->artisan('accounts:warn-unverified');

        Mail::assertNothingQueued();
    }

    #[Test]
    public function the_button_verifies_the_address_weeks_later(): void
    {
        $user = $this->unverified();
        $html = new UnverifiedAccount($user)->render();
        preg_match('#href="([^"]*/email/verify/[^"]*)"#', $html, $link);
        $link = html_entity_decode($link[1]);

        $this->travel(20)->days();
        $this->get($link)->assertRedirect(route('login'));
        $this->actingAs($user)->get($link)->assertRedirect('/home');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function unverified(array $attributes = []): User
    {
        return User::factory()->create(['email_verified_at' => null, 'created_at' => now()->subMonths(12), ...$attributes]);
    }
}
