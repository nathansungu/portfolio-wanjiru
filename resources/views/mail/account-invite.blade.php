<x-mail::message>
# Welcome

Hello {{ $user->name }},

{{ config('app.name') }} has created an account for you. In it you can follow your appointments, service requests and orders, and download any books you buy. Set your password to log in:

<x-mail::button :url="$setPasswordUrl" color="success">
Set my password
</x-mail::button>

If you were not expecting this, you can ignore this email.

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
