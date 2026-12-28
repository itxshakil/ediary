<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ConfirmNewEmail;
use App\Rules\LastingEmail;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TemporaryMailTest extends TestCase
{
    use RefreshDatabase;

    private const string MESSAGE = "Please use an email you can keep. You'll need it if you forget your password.";

    /**
     * @return array<string, array{string}>
     */
    public static function temporaryAddresses(): array
    {
        return [
            'a known service' => ['someone@mailinator.com'],
            'capitals' => ['Someone@YopMail.com'],
            'a subdomain' => ['someone@inbox.mailinator.com'],
        ];
    }

    /**
     * Also guards the monthly update of the list: a mistake in it must not lock real people out.
     *
     * @return array<string, array{string}>
     */
    public static function lastingAddresses(): array
    {
        $domains = [
            'gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'live.com', 'yahoo.com', 'yahoo.co.in', 'icloud.com', 'me.com',
            'proton.me', 'protonmail.com', 'zoho.com', 'aol.com', 'gmx.com', 'gmx.de', 'web.de', 'mail.ru', 'yandex.ru', 'qq.com', '163.com',
            'rediffmail.com', 'fastmail.com', 'tuta.com', 'hey.com',
            // Private forwarding: hides the address, but keeps working.
            'duck.com', 'mozmail.com', 'privaterelay.appleid.com', 'simplelogin.com', 'passmail.net', 'addy.io',
            // Only looks like a listed one.
            'linator.com', 'mailinator.com.example.org',
        ];

        return array_combine($domains, array_map(static fn (string $domain): array => ["someone@{$domain}"], $domains));
    }

    #[Test]
    #[DataProvider('temporaryAddresses')]
    public function a_temporary_address_cannot_sign_up(string $email): void
    {
        $this->from('/register')->post('/register', ['email' => $email, 'password' => 'secret-password'])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => self::MESSAGE]);

        $this->assertGuest();
    }

    #[Test]
    #[DataProvider('lastingAddresses')]
    public function an_address_people_keep_is_accepted(string $email): void
    {
        $this->assertTrue(validator(['email' => $email], ['email' => new LastingEmail()])->passes());
    }

    #[Test]
    public function a_mistyped_address_cannot_be_corrected_to_a_temporary_one(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com', 'email_verified_at' => null, 'password' => bcrypt('secret-password')]);

        $this->actingAs($user)->put('/email/verify', ['email' => 'asha@mailinator.com', 'password' => 'secret-password'])
            ->assertSessionHasErrors(['email' => self::MESSAGE]);

        $this->assertSame('asha@example.com', $user->refresh()->email);
    }

    #[Test]
    public function a_verified_address_cannot_be_changed_to_a_temporary_one(): void
    {
        Mail::fake();
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);

        $this->actingAs($user)->put('/settings/email', ['email' => 'asha@mailinator.com', 'password' => 'secret-password'])
            ->assertSessionHasErrors(['email' => self::MESSAGE]);

        Mail::assertNotOutgoing(ConfirmNewEmail::class);
    }

    #[Test]
    public function people_who_already_have_a_temporary_address_can_still_log_in(): void
    {
        $user = User::factory()->create(['email' => 'early@mailinator.com', 'password' => bcrypt('secret-password')]);

        $this->post('/login', ['login' => 'early@mailinator.com', 'password' => 'secret-password']);

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function the_list_is_one_lowercase_domain_per_line(): void
    {
        $domains = File::lines(LastingEmail::listPath())->filter();

        $this->assertGreaterThan(5000, $domains->count());
        $this->assertSame([], $domains->reject(fn (string $domain): bool => preg_match('/^[a-z0-9.-]+\.[a-z0-9-]+$/', $domain) === 1)->values()->all());
    }
}
