<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\PushService;
use App\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Signs the browser someone is using up for evening reminders, and off again.
 */
final class PushSubscriptionController extends Controller
{
    public function store(Request $request): Response
    {
        abort_unless(PushService::isSetUp(), Response::HTTP_NOT_FOUND);

        $device = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail): void {
                if (! PushService::owns((string) $value)) {
                    $fail('This browser is not supported.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'encoding' => ['required', Rule::in(['aes128gcm', 'aesgcm'])],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->updatePushSubscription($device['endpoint'], $device['keys']['p256dh'], $device['keys']['auth'], $device['encoding']);

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $request->user()->deletePushSubscription($request->string('endpoint')->toString());

        return response()->noContent();
    }
}
