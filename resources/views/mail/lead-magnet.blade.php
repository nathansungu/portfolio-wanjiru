<x-mail::message>
# Thanks for subscribing

Here is your free download, **{{ $title }}**.

<x-mail::button :url="$url">
Download the PDF
</x-mail::button>

The link works for 7 days. You will also get tax deadlines and practical tips by email. You can unsubscribe at any time:
[unsubscribe]({{ route('newsletter.unsubscribe', $subscriber->token) }}).

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
