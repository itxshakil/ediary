<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LoginLimitTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guessing_a_password_is_stopped_after_five_tries(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $this->guess('asha@example.com', times: 5);

        // Even the right password has to wait, and a different way of typing the email doesn't help.
        $this->post('/login', ['login' => ' Asha@Example.com ', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('login'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['login' => 'asha@example.com', 'password' => 'password'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function one_locked_account_does_not_lock_the_others(): void
    {
        $this->guess('asha@example.com', times: 6);
        $other = User::factory()->create(['email' => 'ravi@example.com']);

        $this->post('/login', ['login' => 'ravi@example.com', 'password' => 'password'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($other);
    }

    #[Test]
    public function signing_in_clears_earlier_mistakes(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);

        foreach (range(1, 2) as $_) {
            $this->guess('asha@example.com', times: 4);
            $this->post('/login', ['login' => 'asha@example.com', 'password' => 'password'])->assertRedirect('/home');
            $this->post('/logout');
        }
    }

    private function guess(string $login, int $times): void
    {
        foreach (range(1, $times) as $_) {
            $this->post('/login', ['login' => $login, 'password' => 'wrong-password'])->assertSessionHasErrors('login');
        }
    }
}
