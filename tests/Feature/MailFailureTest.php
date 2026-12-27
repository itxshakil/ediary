<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * A mail server that is down must not turn finished work into an error page.
 */
final class MailFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::extend('failing', fn (): AbstractTransport => new class() extends AbstractTransport
        {
            public function __toString(): string
            {
                return 'failing';
            }

            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('The mail server is down.');
            }
        });
        config(['mail.default' => 'failing', 'mail.mailers.failing' => ['transport' => 'failing']]);
    }

    #[Test]
    public function signing_up_still_works(): void
    {
        $this->post('/register', ['email' => 'new@example.com', 'password' => 'a-long-password'])->assertRedirect('/home');

        $this->assertAuthenticatedAs(User::where('email', 'new@example.com')->sole());
    }

    #[Test]
    public function changing_a_username_or_password_still_works(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)->put('/username', ['username' => 'brand-new'])->assertRedirect();
        $this->assertSame('brand-new', $user->fresh()->username);

        $this->post('/password/change', [
            'current-password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    #[Test]
    public function asking_for_an_email_says_when_it_could_not_be_sent(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->from('/password/reset')->post('/password/email', ['email' => $user->email])
            ->assertRedirect('/password/reset')->assertSessionHas('error')->assertSessionMissing('status');

        $this->from('/contact')->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hello, a question.'])
            ->assertRedirect('/contact')->assertSessionHas('error')->assertSessionHasInput('message');

        $this->actingAs($user)->from('/email/verify')->post('/email/verification-notification')
            ->assertRedirect('/email/verify')->assertSessionHas('error')->assertSessionMissing('resent');
    }
}
