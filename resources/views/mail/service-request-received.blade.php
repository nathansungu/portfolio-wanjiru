<x-mail::message>
# New service request

**{{ $serviceRequest->user->name }}** ({{ $serviceRequest->user->email }}) requested
**{{ $serviceRequest->service_name }}** (KES {{ number_format($serviceRequest->price_kes) }}).

@if ($serviceRequest->notes)
> {{ $serviceRequest->notes }}
@endif

<x-mail::button :url="route('admin.requests.index')">
Open requests
</x-mail::button>
</x-mail::message>
