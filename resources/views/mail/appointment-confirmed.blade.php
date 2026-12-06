<x-mail::message>
# Your appointment is confirmed

Hello {{ $appointment->name }},

@if ($appointment->wasRecordedByOwner())
{{ config('app.name') }} has booked this appointment for you, as discussed.

@endif

**{{ $appointment->type->label() }}** ({{ $appointment->duration_minutes }} min)
**{{ $appointment->starts_at->format('l j F Y, H:i') }} EAT**
{{ $appointment->mode->label() }}@if ($appointment->mode === \App\Enums\MeetingMode::InPerson) at {{ config('booking.venue') }}@else. A meeting link or call details will follow before the session.@endif

<x-mail::button :url="$appointment->googleCalendarUrl()">
Add to Google Calendar
</x-mail::button>

Using Outlook or Apple Calendar? Open the attached **appointment.ics** to add it.

@if ($setPasswordUrl)
We created an account for you so you can see and manage your bookings. Set your password to log in next time:

<x-mail::button :url="$setPasswordUrl" color="success">
Set my password
</x-mail::button>
@else
You can manage this appointment any time from your account.
@endif

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
