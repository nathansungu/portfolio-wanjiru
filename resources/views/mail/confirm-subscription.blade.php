<x-mail::message>
# Confirm your subscription

Someone (hopefully you) asked to receive tax tips and updates from {{ config('app.name') }}. Click the button to accept.

<x-mail::button :url="$url">
Yes, subscribe me
</x-mail::button>

The link works for 3 days. If you did not ask for this, ignore this email and nothing will happen.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
