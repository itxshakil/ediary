<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * A password change may be locking someone else out, so every other way in has to close with it.
 */
final class PasswordChangeSecurityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function other_browsers_are_signed_out(): void
    {
        $user = $this->writer();
        $this->post('/login', ['login' => $user->email, 'password' => 'old-password'])->assertRedirect();
        $this->get('/home')->assertOk();

        // The same session, after the password was changed from somewhere else.
        $user->forceFill(['password' => Hash::make('changed-elsewhere')])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/home')->assertRedirect('/login');
    }

    #[Test]
    public function the_browser_that_changed_it_stays_signed_in(): void
    {
        Mail::fake();
        $user = $this->writer();
        $this->post('/login', ['login' => $user->email, 'password' => 'old-password']);
        $this->changePassword()->assertRedirect('/home');
        $this->app['auth']->forgetGuards();

        $this->get('/home')->assertOk();
    }

    #[Test]
    public function apps_are_disconnected_even_if_the_notice_cannot_be_sent(): void
    {
        $user = $this->writer();
        $this->connectApp($user);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('The mail server is down'));

        $this->actingAs($user);
        $this->changePassword();

        $this->assertSame(0, $user->connectedApps()->count());
    }

    #[Test]
    public function resetting_a_forgotten_password_disconnects_apps_too(): void
    {
        $user = $this->writer();
        $this->connectApp($user);

        $this->post('/password/reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(0, $user->connectedApps()->count());
    }

    private function writer(): User
    {
        return User::factory()->create(['password' => Hash::make('old-password')]);
    }

    private function connectApp(User $user): void
    {
        $client = resolve(ClientRepository::class)->createAuthorizationCodeGrantClient('App', ['https://app.example/callback'], confidential: false);
        $user->connectedApps()->create(['client_id' => $client->getKey(), 'can_read' => true]);
    }

    private function changePassword(): TestResponse
    {
        return $this->post('/password/change', [
            'current-password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);
    }
}
