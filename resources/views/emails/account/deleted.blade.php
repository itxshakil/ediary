@component('mail::message')
# Your account was deleted

Your entries, comments, photo and connected apps are gone, and we can't bring them back.

If this wasn't you, [contact us]({{ url('/contact') }}).

{{ config('app.name') }}
@endcomponent
