<x-mail::message>
# Thank you for your purchase

Hello {{ $order->user->name }}, your payment was received.

**Order {{ $order->reference }}**, paid by {{ $order->payment_method->label() }}

<x-mail::table>
| Book | Price |
| :--- | ----: |
@foreach ($order->items as $item)
| {{ $item->title }} | KES {{ number_format($item->price_kes) }} |
@endforeach
| **Total** | **KES {{ number_format($order->total_kes) }}** |
</x-mail::table>

Your books are ready in your library.

<x-mail::button :url="route('portal.dashboard')">
Open my library
</x-mail::button>

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
