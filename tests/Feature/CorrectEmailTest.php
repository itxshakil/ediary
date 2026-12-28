<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CorrectEmailTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_mistyped_address_can_be_corrected_before_it_is_verified(): void
    {
        Notification::fake();
        $user = $this->unverified();

        $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee('ana@gmial.com')->assertSeeHtml('action="' . route('verification.email') . '"');

        $this->put(route('verification.email'), ['email' => ' Ana@Gmail.com ', 'password' => 'my-password'])
            ->assertRedirect(route('verification.notice'))->assertSessionHas('success');

        $this->assertSame('ana@gmail.com', $user->fresh()->email);
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    #[Test]
    public function it_takes_the_password_and_an_unused_address(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'taken@example.com']);
        $user = $this->unverified();

        $this->actingAs($user)->put(route('verification.email'), ['email' => 'ana@gmail.com', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->put(route('verification.email'), ['email' => 'Taken@example.com', 'password' => 'my-password'])->assertSessionHasErrors('email');

        $this->assertSame('ana@gmial.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    #[Test]
    public function a_verified_address_is_not_changed_here(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com', 'password' => Hash::make('my-password')]);

        $this->actingAs($user)->put(route('verification.email'), ['email' => 'other@example.com', 'password' => 'my-password'])->assertRedirect('/home');

        $this->assertSame('ana@example.com', $user->fresh()->email);
    }

    private function unverified(): User
    {
        return User::factory()->create(['email' => 'ana@gmial.com', 'email_verified_at' => null, 'password' => Hash::make('my-password')]);
    }
}
