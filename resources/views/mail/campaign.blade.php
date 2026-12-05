<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f4f4f2;font-family:Arial,Helvetica,sans-serif;color:#222;">
    <div style="max-width:600px;margin:0 auto;background:#fff;padding:28px;border-radius:6px;line-height:1.55;">
        <h1 style="font-size:22px;margin:0 0 16px;">{{ $campaign->subject }}</h1>
        {{-- Body was sanitized by HtmlSanitizer before it was stored. --}}
        {!! $campaign->body !!}
    </div>
    <p style="max-width:600px;margin:16px auto 0;font-size:12px;color:#666;text-align:center;">
        You receive this because you subscribed to updates from {{ config('app.name') }}.
        <a href="{{ $unsubscribeUrl }}">Unsubscribe</a>
    </p>
</body>
</html>
