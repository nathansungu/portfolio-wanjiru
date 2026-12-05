<x-mail::message>
# Your login code

Hello {{ $user->name }}, use this code to finish signing in. Press and hold (or double-click) the code to select and copy it:

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

It expires in {{ $minutes }} minutes and works once. If you did not try to sign in, change your password.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
