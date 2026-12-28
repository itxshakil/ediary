<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Mail\PasskeyAdded;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SoftwareSecurityKey;
use Tests\TestCase;

final class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private SoftwareSecurityKey $device;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['passkeys.relying_party_id' => 'ediary.test', 'passkeys.allowed_origins' => ['https://ediary.test']]);
        $this->user = User::factory()->create(['email' => 'ana@example.com', 'password' => Hash::make('my-password'), 'timezone' => 'UTC']);
        $this->device = new SoftwareSecurityKey('https://ediary.test', 'ediary.test');
    }

    #[Test]
    public function a_passkey_can_be_added_after_confirming_the_password(): void
    {
        $this->actingAs($this->user)->get('/settings')->assertSeeHtml('href="' . route('passkeys') . '"');
        $this->get(route('passkeys'))->assertRedirect(route('password.confirm'));
        $this->getJson('/user/passkeys/options')->assertStatus(423);

        $this->post('/password/confirm', ['password' => 'my-password'])->assertRedirect(route('passkeys'));
        $this->addPasskey()->assertSuccessful();

        $this->get(route('passkeys'))->assertOk()->assertSee('My laptop')->assertSee('Not used yet');
        Mail::assertSent(PasskeyAdded::class, fn (PasskeyAdded $mail): bool => $mail->hasTo('ana@example.com') && $mail->name === 'My laptop');
    }

    #[Test]
    public function it_logs_in_and_keeps_what_a_password_login_does(): void
    {
        $this->givenAPasskey();
        $entry = Diary::factory()->create(['user_id' => User::factory()->create()->id, 'privacy' => 'public']);
        $path = route('diary.public', $entry, absolute: false);

        $this->get(route('login', ['next' => $path]))->assertOk();
        $this->logIn(['timezone' => 'Europe/Berlin', 'remember' => true])->assertOk()->assertJson(['redirect' => url($path)]);

        $this->assertAuthenticatedAs($this->user);
        $this->assertSame('Europe/Berlin', $this->user->fresh()->timezone);
        $this->assertNotNull($this->user->passkeys()->sole()->last_used_at);
        $this->get('/home')->assertOk();
    }

    #[Test]
    public function without_a_page_to_return_to_it_opens_the_journal(): void
    {
        $this->givenAPasskey();

        $this->logIn()->assertJson(['redirect' => url('/home')]);
    }

    #[Test]
    public function a_removed_or_foreign_passkey_is_refused(): void
    {
        $this->givenAPasskey();
        $options = $this->getJson('/passkeys/login/options')->json('options');
        $answer = $this->device->answer($options);

        // The same signature can't be used twice.
        $this->postJson('/passkeys/login', ['credential' => $answer])->assertOk();
        auth()->logout();
        $this->postJson('/passkeys/login', ['credential' => $answer])->assertUnprocessable();
        $this->assertGuest();

        $elsewhere = new SoftwareSecurityKey('https://evil.example', 'ediary.test');
        $this->postJson('/passkeys/login', ['credential' => $elsewhere->answer($this->getJson('/passkeys/login/options')->json('options'))])->assertUnprocessable();

        $this->user->passkeys()->delete();
        $this->logIn()->assertUnprocessable();
        $this->assertGuest();
    }

    #[Test]
    public function an_answer_given_to_another_site_does_not_work_here(): void
    {
        $phished = new SoftwareSecurityKey('https://ediary-login.example', 'ediary.test');
        $this->confirmed();
        $options = $this->getJson('/user/passkeys/options')->json('options');

        $this->postJson('/user/passkeys', ['name' => 'Phished', 'credential' => $phished->register($options)])->assertUnprocessable();
        $this->assertSame(0, $this->user->passkeys()->count());
    }

    #[Test]
    public function only_the_owner_can_remove_a_passkey(): void
    {
        $this->givenAPasskey();
        $passkey = $this->user->passkeys()->sole();

        $this->confirmed(User::factory()->create(['password' => Hash::make('my-password')]))->deleteJson(route('passkey.destroy', $passkey))->assertForbidden();
        $this->assertModelExists($passkey);

        $this->flushSession();
        $this->confirmed()->deleteJson(route('passkey.destroy', $passkey))->assertSuccessful();
        $this->assertModelMissing($passkey);
    }

    #[Test]
    public function it_can_stand_in_for_the_password_when_that_is_asked_for_again(): void
    {
        $this->givenAPasskey();
        $this->actingAs($this->user)->get('/request-data')->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertSeeHtml('data-passkey-confirm');

        $options = $this->getJson('/passkeys/confirm/options')->json('options');
        $this->postJson('/passkeys/confirm', ['credential' => $this->device->answer($options)])->assertJson(['redirect' => url('/request-data')]);

        $this->get('/request-data')->assertOk();
    }

    #[Test]
    public function people_without_one_are_not_offered_it_when_confirming(): void
    {
        $this->actingAs($this->user)->get(route('password.confirm'))->assertDontSeeHtml('data-passkey-confirm');
    }

    #[Test]
    public function a_busy_network_can_open_the_login_page_many_times(): void
    {
        foreach (range(1, 30) as $ignored) {
            $this->getJson('/passkeys/login/options')->assertOk();
        }
    }

    #[Test]
    public function guessing_is_still_limited(): void
    {
        foreach (range(1, 60) as $ignored) {
            $this->postJson('/passkeys/login', []);
        }

        $this->postJson('/passkeys/login', [])->assertTooManyRequests();
    }

    #[Test]
    public function changing_the_password_points_out_the_passkeys_that_still_work(): void
    {
        $this->givenAPasskey();

        $this->actingAs($this->user)->post('/password/change', ['current-password' => 'my-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect(route('passkeys'));
        $this->assertSame(1, $this->user->passkeys()->count());
    }

    #[Test]
    public function deleting_the_account_removes_them(): void
    {
        $this->givenAPasskey();

        $this->actingAs($this->user)->delete(route('account.destroy'), ['password' => 'my-password']);

        $this->assertDatabaseEmpty('passkeys');
    }

    #[Test]
    public function the_login_page_offers_passkeys_in_the_username_field(): void
    {
        $this->get('/login')->assertSeeHtml('autocomplete="username webauthn"')->assertSeeHtml('data-passkey-login');
    }

    private function confirmed(?User $user = null): self
    {
        $this->actingAs($user ?? $this->user)->withSession(['auth.password_confirmed_at' => time()]);

        return $this;
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    private function addPasskey(): TestResponse
    {
        $options = $this->getJson('/user/passkeys/options')->assertOk()->json('options');

        return $this->postJson('/user/passkeys', ['name' => 'My laptop', 'credential' => $this->device->register($options)]);
    }

    private function givenAPasskey(): void
    {
        $this->confirmed()->addPasskey()->assertSuccessful();
        auth()->logout();
        $this->flushSession();
    }

    /**
     * @param  array<string, mixed>       $extra
     * @return TestResponse<JsonResponse>
     */
    private function logIn(array $extra = []): TestResponse
    {
        $options = $this->getJson('/passkeys/login/options')->assertOk()->json('options');

        return $this->postJson('/passkeys/login', ['credential' => $this->device->answer($options), ...$extra]);
    }
}
