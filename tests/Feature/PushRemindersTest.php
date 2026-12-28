<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Enums\ReminderKind;
use App\Mail\Reminder;
use App\Notifications\WritingReminder;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PushRemindersTest extends TestCase
{
    use RefreshDatabase;

    private const string DEVICE = 'https://fcm.googleapis.com/fcm/send/device-one';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
        config(['webpush.vapid.public_key' => 'public-key', 'webpush.vapid.private_key' => 'private-key']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badEndpoints(): array
    {
        return [
            'our own network' => ['https://127.0.0.1/admin'],
            'any website' => ['https://example.com/push'],
            'a lookalike' => ['https://fcm.googleapis.com.evil.example/x'],
            'credentials before another host' => ['https://fcm.googleapis.com@evil.example/x'],
            'not encrypted' => ['http://fcm.googleapis.com/x'],
            'another port' => ['https://fcm.googleapis.com:8443/x'],
        ];
    }

    #[Test]
    public function a_device_can_be_signed_up_and_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('settings.push'), $this->device())->assertNoContent();
        $this->assertSame([self::DEVICE], $user->pushSubscriptions()->pluck('endpoint')->all());

        $this->deleteJson(route('settings.push'), ['endpoint' => self::DEVICE])->assertNoContent();
        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    #[Test]
    public function a_shared_device_follows_whoever_signed_it_up_last(): void
    {
        [$first, $second] = User::factory()->count(2)->create();
        $this->actingAs($first)->postJson(route('settings.push'), $this->device());

        $this->flushSession();
        $this->actingAs($second)->postJson(route('settings.push'), $this->device())->assertNoContent();

        $this->assertSame([0, 1], [$first->pushSubscriptions()->count(), $second->pushSubscriptions()->count()]);
    }

    /**
     * The server sends requests to this address, so it may only belong to a browser's push service.
     */
    #[Test]
    #[DataProvider('badEndpoints')]
    public function only_real_push_services_are_accepted(string $endpoint): void
    {
        $this->actingAs(User::factory()->create())->postJson(route('settings.push'), $this->device($endpoint))->assertJsonValidationErrors('endpoint');
    }

    #[Test]
    public function a_signed_up_device_gets_the_reminder_instead_of_an_email(): void
    {
        $user = $this->writer();
        $user->updatePushSubscription(self::DEVICE, 'key', 'token', 'aes128gcm');

        $this->artisan('diary:send-reminders')->assertSuccessful();
        $this->artisan('diary:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, WritingReminder::class, 1);
        Mail::assertNothingQueued();
    }

    #[Test]
    public function email_off_and_device_on_still_reminds(): void
    {
        $user = $this->writer(['reminders_enabled' => false]);
        $user->updatePushSubscription(self::DEVICE, 'key', 'token', 'aes128gcm');

        $this->artisan('diary:send-reminders');

        Notification::assertSentTo($user, WritingReminder::class);
    }

    #[Test]
    public function without_server_keys_nothing_is_offered_and_email_carries_on(): void
    {
        config(['webpush.vapid.public_key' => null]);
        $user = $this->writer();
        $user->updatePushSubscription(self::DEVICE, 'key', 'token', 'aes128gcm');

        $this->artisan('diary:send-reminders');

        Mail::assertQueued(Reminder::class);
        Notification::assertNothingSent();
        $this->actingAs($user)->get('/settings')->assertDontSeeHtml('data-push-key');
        $this->postJson(route('settings.push'), $this->device())->assertNotFound();
    }

    #[Test]
    public function the_notification_opens_the_form_and_never_quotes_an_entry(): void
    {
        $user = $this->writer();
        $message = new WritingReminder(ReminderKind::Streak, 4)->toWebPush($user)->toArray();

        $this->assertStringContainsString('4-day', $message['title']);
        $this->assertStringStartsWith('/diaries/create', $message['data']['url']);
        $this->assertStringNotContainsString('My secret thoughts', (string) json_encode($message));
        foreach (['icon', 'badge'] as $image) {
            $this->assertFileExists(public_path($message[$image]));
        }
    }

    #[Test]
    public function a_late_notification_is_not_delivered_the_next_day(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        $reminder = new WritingReminder(ReminderKind::Streak);

        foreach (['2026-10-20 02:30' => 3 * 60 * 60, '2026-10-20 17:30' => 60 * 60] as $utc => $seconds) {
            $this->travelTo(Carbon::parse($utc, 'UTC'));
            $this->assertEqualsWithDelta($seconds, $reminder->toWebPush($user)->getOptions()['TTL'], 1);
        }
    }

    #[Test]
    public function a_reminder_can_come_back_once_an_hour_later(): void
    {
        $user = $this->writer();
        $message = $this->reminder()->toWebPush($user)->toArray();
        $this->assertSame(['write', 'later'], array_column($message['actions'], 'action'));

        // The worker asks without a session: a tap must work long after the last visit.
        $this->post($message['data']['later'])->assertNoContent();
        $this->post($message['data']['later'])->assertNoContent();

        Notification::assertSentToTimes($user, WritingReminder::class, 1);
        Notification::assertSentTo($user, function (WritingReminder $again) use ($user): bool {
            $second = $again->toWebPush($user)->toArray();

            return $again->delay->equalTo(now()->addHour()) && $second['title'] === 'Keep your 4-day streak going'
                && array_column($second['actions'], 'action') === ['write'] && ! isset($second['data']['later']);
        });
    }

    #[Test]
    public function a_reminder_is_not_sent_once_the_day_is_written_or_over(): void
    {
        $user = $this->writer();
        $again = new WritingReminder(ReminderKind::Streak, 4, againOn: '2026-10-20');
        $this->assertTrue($again->shouldSend($user));

        $this->travelTo(Carbon::parse('2026-10-20 18:45', 'UTC')); // 0:15 the next day in Kolkata
        $this->assertFalse($again->shouldSend($user));

        $this->travelTo(Carbon::parse('2026-10-20 15:30', 'UTC'));
        Diary::factory()->create(['user_id' => $user->id, 'created_at' => now()]);
        $this->assertFalse($again->shouldSend($user));
        $this->assertFalse($this->reminder()->shouldSend($user));
    }

    #[Test]
    public function later_is_only_offered_and_accepted_while_it_is_still_today(): void
    {
        $user = $this->writer();
        $later = $this->reminder()->toWebPush($user)->toArray()['data']['later'];

        $this->travelTo(Carbon::parse('2026-10-20 17:45', 'UTC')); // 23:15 in Kolkata
        $this->assertSame(['write'], array_column($this->reminder()->toWebPush($user)->toArray()['actions'], 'action'));
        $this->post($later)->assertConflict();

        $this->travelTo(Carbon::parse('2026-10-20 18:45', 'UTC'));
        $this->post($later)->assertForbidden();
        $this->post(route('reminders.later', ['user' => $user, 'kind' => 'streak']))->assertForbidden();
        Notification::assertNothingSent();
    }

    #[Test]
    public function deleting_an_account_forgets_its_devices(): void
    {
        $user = User::factory()->create(['password' => bcrypt('my-password')]);
        $user->updatePushSubscription(self::DEVICE, 'key', 'token', 'aes128gcm');

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'my-password'])->assertRedirect('/');

        $this->assertDatabaseEmpty('push_subscriptions');
    }

    #[Test]
    public function settings_offers_it_when_the_server_can_send(): void
    {
        $this->actingAs(User::factory()->create())->get('/settings')->assertSeeHtml('data-push-key="public-key"');
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function writer(array $attributes = []): User
    {
        $this->travelTo(Carbon::parse('2026-10-20 14:30', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Kolkata', 'created_at' => now()->subMonth(), ...$attributes]);
        Diary::factory()->create(['user_id' => $user->id, 'entry' => 'My secret thoughts', 'created_at' => now()->subDay()->setTime(6, 0)]);

        return $user;
    }

    private function reminder(): WritingReminder
    {
        return new WritingReminder(ReminderKind::Streak, 4);
    }

    /**
     * @return array<string, mixed>
     */
    private function device(string $endpoint = self::DEVICE): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'device-key', 'auth' => 'device-token'], 'encoding' => 'aes128gcm'];
    }
}
