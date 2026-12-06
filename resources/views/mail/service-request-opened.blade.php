<x-mail::message>
# Your request: {{ $serviceRequest->service_name }}

Hello {{ $serviceRequest->user->name }},

{{ config('app.name') }} has opened a request for **{{ $serviceRequest->service_name }}** for you, as discussed.

@if ($showPrice)
**Price:** KES {{ number_format($serviceRequest->price_kes) }}
@endif
**Status:** {{ $serviceRequest->status->label() }}

You will get an email each time the status changes.

<x-mail::button :url="route('portal.requests.index')">
View my requests
</x-mail::button>

If you were not expecting this, reply to this email and let us know.

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
