<x-mail::message>
# Welcome

Hello {{ $user->name }},

We created an account for you so you can see your orders and download your books. Set your password to log in:

<x-mail::button :url="$setPasswordUrl" color="success">
Set my password
</x-mail::button>

If you were not expecting this, you can ignore this email.

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
