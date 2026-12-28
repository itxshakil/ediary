<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ReminderKind;
use App\Notifications\WritingReminder;
use App\Support\Timezone;
use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class ReminderController
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reminders_enabled' => ['nullable', 'boolean'],
            'timezone' => ['required', 'string', Rule::in(Timezone::identifiers())],
            'reminder_hour' => ['nullable', 'integer', Rule::in(range(...User::REMINDER_HOURS))],
        ]);

        $request->user()->update([
            'reminders_enabled' => $request->boolean('reminders_enabled'),
            'timezone' => $validated['timezone'],
            'reminder_hour' => $validated['reminder_hour'] ?? $request->user()->reminderHour(),
        ]);

        return redirect('/settings')->with('success', 'Reminder settings saved.');
    }

    /**
     * "Remind me later" on a notification: brings it back once, an hour from now. The service worker
     * asks for it with a signed link, without a session.
     */
    public function later(Request $request, User $user): Response
    {
        abort_unless(WritingReminder::canComeAgain($user), HttpResponse::HTTP_CONFLICT);

        $today = $user->localDay()->toDateString();
        // Two devices can show the same reminder, and a tap can arrive twice.
        if (Cache::add("reminder-again:{$user->id}:{$today}", value: true, ttl: now()->addDay())) {
            $again = new WritingReminder($request->enum('kind', ReminderKind::class) ?? ReminderKind::Streak, $request->integer('streak') ?: null, $today);
            $user->notify($again->delay(now()->addHour()));
        }

        return response()->noContent();
    }

    /**
     * Reached from the link in a reminder: asks before acting, so link scanners can't unsubscribe anyone.
     */
    public function confirmUnsubscribe(User $user): View
    {
        return view('reminders.unsubscribe', ['user' => $user, 'done' => false]);
    }

    /**
     * The confirm button, and mail clients' one-click unsubscribe (RFC 8058), both post here.
     */
    public function unsubscribe(User $user): View
    {
        $user->update(['reminders_enabled' => false]);

        return view('reminders.unsubscribe', ['user' => $user, 'done' => true]);
    }
}
