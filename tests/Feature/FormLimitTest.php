<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ContactUs;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FormLimitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function forms(): array
    {
        return [
            'login' => ['/login', 30, 'login'],
            'sign-up' => ['/register', 10, 'email'],
            'forgotten password' => ['/password/email', 10, 'email'],
            'new password' => ['/password/reset', 10, 'email'],
            'contact' => ['/contact', 5, 'message'],
        ];
    }

    #[Test]
    #[DataProvider('forms')]
    public function a_flood_from_one_network_is_asked_to_wait(string $path, int $allowed, string $field): void
    {
        foreach (range(1, $allowed) as $_) {
            $this->from($path)->post($path);
            $this->assertStringNotContainsString('Too many', (string) session('errors')?->first($field));
        }

        $this->from($path)->post($path, ['email' => 'asha@example.com', 'password' => 'a-secret'])->assertRedirect($path);
        $this->assertStringContainsString('Too many tries', session('errors')->first($field));
        $this->assertSame('asha@example.com', session()->getOldInput('email'));
        $this->assertNull(session()->getOldInput('password'));

        $this->postJson($path)->assertTooManyRequests()->assertJsonValidationErrorFor($field);

        // Another network isn't affected, and neither is this one a minute later.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->postJson($path)->assertUnprocessable();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->travel(61)->seconds();
        $this->postJson($path)->assertUnprocessable();
    }

    #[Test]
    public function changing_ipv6_address_within_one_connection_does_not_help(): void
    {
        foreach (range(1, 5) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:1:2::{$i}"])->postJson('/contact')->assertUnprocessable();
            $this->postJson('/login', ['login' => 'asha@example.com', 'password' => 'wrong'])->assertJsonPath('errors.login.0', __('auth.failed'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2:ffff::9'])->postJson('/contact')->assertTooManyRequests();
        $this->assertStringContainsString('Too many login', (string) $this->postJson('/login', ['login' => 'asha@example.com', 'password' => 'wrong'])->json('errors.login.0'));

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:3::1'])->postJson('/contact')->assertUnprocessable();
    }

    #[Test]
    public function a_flood_of_messages_or_accounts_stops_at_the_limit(): void
    {
        Mail::fake();
        foreach (range(1, 12) as $i) {
            $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'message' => "Message {$i}"]);
            $this->post('/register', ['email' => "writer{$i}@example.com", 'password' => 'secret-password']);
            $this->post('/logout');
        }

        Mail::assertSentCount(5);
        Mail::assertSent(ContactUs::class, 5);
        $this->assertSame(10, User::count());
    }
}
