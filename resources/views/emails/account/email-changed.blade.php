@component('mail::message')
# Your email was changed

Your Ediary account now uses **{{ $newEmail }}**. We no longer send anything to this address.

If this wasn't you, [contact us]({{ url('/contact') }}) right away.

{{ config('app.name') }}
@endcomponent
