@component('mail::message')
# Confirm your new email

Open this link in the browser where you use Ediary. It works for one hour.

@component('mail::button', ['url' => $url])
Use this email
@endcomponent

If you didn't ask for this, ignore this email and nothing will change.

{{ config('app.name') }}
@endcomponent
