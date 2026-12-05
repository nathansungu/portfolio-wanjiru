<x-mail::message>
# Booking cancelled by the client

**{{ $appointment->name }}** ({{ $appointment->email }}@if ($appointment->phone), {{ $appointment->phone }}@endif) cancelled:

**{{ $appointment->type->label() }}**, ~~{{ $appointment->starts_at->format('l j F Y, H:i') }} EAT~~
{{ $appointment->mode->label() }}

The slot is free again and can be booked by someone else.

<x-mail::button :url="route('admin.appointments.index')">
View appointments
</x-mail::button>

Reply to this email to reach the client.
</x-mail::message>
