<x-mail::message>
# New message from {{ $contactMessage->name }}

**Email:** {{ $contactMessage->email }}

{{ $contactMessage->message }}

Reply to this email to respond directly.
</x-mail::message>
