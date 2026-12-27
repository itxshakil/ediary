<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ConfirmNewEmail;
use App\Mail\EmailChanged;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A verified address only changes once the new one is confirmed, so a typo or a borrowed
 * session can't take the account away from its owner.
 */
final class ChangeEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->user = User::factory()->create(['email' => 'old@example.com', 'password' => Hash::make('my-password')]);
        $this->actingAs($this->user);
    }

    #[Test]
    public function the_address_changes_when_the_link_sent_to_it_is_opened(): void
    {
        $this->get('/settings')->assertSeeHtml('action="' . route('settings.email') . '"');
        $link = $this->askFor(' New@Example.com ');

        $this->assertSame('old@example.com', $this->user->fresh()->email);

        $this->get($link)->assertRedirect('/settings')->assertSessionHas('success');
        $this->assertSame('new@example.com', $this->user->fresh()->email);
        $this->assertTrue($this->user->fresh()->hasVerifiedEmail());
        Mail::assertSent(EmailChanged::class, fn (EmailChanged $mail): bool => $mail->hasTo('old@example.com'));
    }

    #[Test]
    public function it_takes_the_password_and_a_different_unused_address(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->put(route('settings.email'), ['email' => 'new@example.com', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->put(route('settings.email'), ['email' => 'taken@example.com', 'password' => 'my-password'])->assertSessionHasErrors('email');
        $this->put(route('settings.email'), ['email' => 'old@example.com', 'password' => 'my-password'])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    #[Test]
    public function the_link_only_works_for_the_person_who_asked(): void
    {
        $link = $this->askFor('new@example.com');
        $stranger = User::factory()->create();

        $this->flushSession();
        $this->actingAs($stranger)->get($link)->assertForbidden();
        $this->get(str_replace('new', 'evil', $link))->assertForbidden();

        $this->assertSame('old@example.com', $this->user->fresh()->email);
        $this->assertNotSame('new@example.com', $stranger->fresh()->email);
    }

    #[Test]
    public function an_old_link_stops_working(): void
    {
        $first = $this->askFor('first@example.com');
        $second = $this->askFor('second@example.com');
        $this->get($second)->assertSessionHas('success');

        $this->get($first)->assertRedirect('/settings')->assertSessionHas('error');
        $this->assertSame('second@example.com', $this->user->fresh()->email);

        $third = $this->askFor('third@example.com');
        // Changing the password shuts out whoever asked for the change.
        $this->user->fresh()->forceFill(['password' => Hash::make('another-password')])->save();
        $this->flushSession();
        $this->actingAs($this->user->fresh())->get($third)->assertSessionHas('error');
        $this->assertSame('second@example.com', $this->user->fresh()->email);
    }

    #[Test]
    public function an_address_taken_in_the_meantime_is_refused(): void
    {
        $link = $this->askFor('new@example.com');
        User::factory()->create(['email' => 'new@example.com']);

        $this->get($link)->assertRedirect('/settings')->assertSessionHas('error');
        $this->assertSame('old@example.com', $this->user->fresh()->email);
    }

    private function askFor(string $email): string
    {
        $this->put(route('settings.email'), ['email' => $email, 'password' => 'my-password'])
            ->assertSessionHasNoErrors()->assertRedirect('/settings')->assertSessionHas('success');

        $address = mb_strtolower(mb_trim($email));

        return Mail::sent(ConfirmNewEmail::class, fn (ConfirmNewEmail $mail): bool => $mail->hasTo($address))->last()->url;
    }
}
