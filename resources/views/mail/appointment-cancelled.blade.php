<x-mail::message>
# Your appointment has been cancelled

Hello {{ $appointment->name }},

@if ($byOwner)
I'm sorry, but I've had to cancel your appointment:
@else
As requested, your appointment has been cancelled:
@endif

**{{ $appointment->type->label() }}** ({{ $appointment->duration_minutes }} min)
~~{{ $appointment->starts_at->format('l j F Y, H:i') }} EAT~~

If you added it to your calendar, open the attached **cancellation.ics** to remove it (Google Calendar: delete the event).

@if ($byOwner)
Please pick another time that suits you:
@else
Whenever you're ready, you can book a new time:
@endif

<x-mail::button :url="route('book')">
Book a new time
</x-mail::button>

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
