@component('mail::message')
# Do you still want your account?

You signed up for Ediary in {{ $user->created_at->format('F Y') }} and haven't confirmed your email or written anything yet. We may delete accounts like this one in the future.

To keep yours, log in and confirm your email. The button works for {{ $days }} days.

@component('mail::button', ['url' => $url])
Keep my account
@endcomponent

If you don't need it, or you never signed up, you can ignore this email. We won't send it again.

{{ config('app.name') }}
@endcomponent
