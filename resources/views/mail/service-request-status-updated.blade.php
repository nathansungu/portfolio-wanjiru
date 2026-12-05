<x-mail::message>
# Your request is now: {{ $serviceRequest->status->label() }}

Hello {{ $serviceRequest->user->name }},

the status of your request for **{{ $serviceRequest->service_name }}** has changed to **{{ $serviceRequest->status->label() }}**.

<x-mail::button :url="route('portal.dashboard')">
View my requests
</x-mail::button>

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
