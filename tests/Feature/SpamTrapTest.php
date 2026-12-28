<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SpamTrapTest extends TestCase
{
    use RefreshDatabase;

    private const string TRY_AGAIN = 'Something went wrong. Please try again.';

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function forms(): array
    {
        return [
            'sign-up' => ['/register', ['email' => 'bot@example.com', 'password' => 'secret-password']],
            'contact' => ['/contact', ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Buy now']],
        ];
    }

    /**
     * @param array<string, string> $fields
     */
    #[Test]
    #[DataProvider('forms')]
    public function a_form_with_the_hidden_field_filled_in_does_nothing(string $path, array $fields): void
    {
        Mail::fake();
        Notification::fake();

        $this->from($path)->post($path, [...$fields, 'website' => 'https://spam.example'])
            ->assertRedirect($path)
            ->assertSessionHasErrors(['email' => self::TRY_AGAIN])
            ->assertSessionHasInput('email', 'bot@example.com')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.website');

        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();
    }

    /**
     * @param array<string, string> $fields
     */
    #[Test]
    #[DataProvider('forms')]
    public function a_script_gets_the_same_answer(string $path, array $fields): void
    {
        $this->postJson($path, [...$fields, 'website' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => self::TRY_AGAIN]);
    }

    #[Test]
    public function people_send_the_hidden_field_empty_and_sign_up_as_usual(): void
    {
        $this->post('/register', ['email' => 'asha@example.com', 'password' => 'secret-password', 'website' => ''])->assertRedirect('/home');

        $this->assertAuthenticated();
    }

    #[Test]
    public function every_sign_up_and_contact_form_has_the_hidden_field(): void
    {
        foreach (['/', '/register', '/contact'] as $page) {
            $this->get($page)->assertSeeHtmlInOrder(['inert', 'name="website"', 'type="submit"']);
        }
    }
}
