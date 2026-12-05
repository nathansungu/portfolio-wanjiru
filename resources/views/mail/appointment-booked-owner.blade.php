<x-mail::message>
# New booking

**{{ $appointment->name }}** ({{ $appointment->email }}@if ($appointment->phone), {{ $appointment->phone }}@endif)

**{{ $appointment->type->label() }}**, {{ $appointment->starts_at->format('l j F Y, H:i') }} EAT
{{ $appointment->mode->label() }}

@if ($appointment->notes)
> {{ $appointment->notes }}
@endif

Reply to this email to reach the client.
</x-mail::message>
