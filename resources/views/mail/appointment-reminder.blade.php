<x-mail::message>
# Reminder: {{ $hours === 1 ? 'starting in 1 hour' : 'tomorrow' }}

@if ($forOwner)
You have **{{ $appointment->type->label() }}** with **{{ $appointment->name }}**
@else
Your **{{ $appointment->type->label() }}** with Wanjiru Kamau
@endif
is at **{{ $appointment->starts_at->format('l j F, H:i') }} EAT** ({{ $appointment->mode->label() }}).

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
