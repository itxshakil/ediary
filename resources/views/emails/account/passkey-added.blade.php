@component('mail::message')
# A passkey was added

**{{ $name }}** can now log in to your Ediary account.

If this wasn't you, [remove it]({{ route('passkeys') }}) and [change your password]({{ url('/password/change') }}) right away.

{{ config('app.name') }}
@endcomponent
