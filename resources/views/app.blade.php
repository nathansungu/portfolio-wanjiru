<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f4f2f9;
            }

            html.dark {
                background-color: #12162a;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @php($seo = $page['props']['seo'] ?? \App\DTOs\SeoData::fallback()->toArray())
        <x-inertia::head>
            <title>{{ $seo['fullTitle'] }}</title>
            <meta head-key="description" name="description" content="{{ $seo['description'] }}">
            <meta head-key="robots" name="robots" content="{{ $seo['index'] ? 'index, follow' : 'noindex, nofollow' }}">
            <link head-key="canonical" rel="canonical" href="{{ $seo['url'] }}">
            <meta head-key="og:site_name" property="og:site_name" content="{{ config('app.name') }}">
            <meta head-key="og:locale" property="og:locale" content="en_KE">
            <meta head-key="og:type" property="og:type" content="{{ $seo['type'] }}">
            <meta head-key="og:title" property="og:title" content="{{ $seo['fullTitle'] }}">
            <meta head-key="og:description" property="og:description" content="{{ $seo['description'] }}">
            <meta head-key="og:url" property="og:url" content="{{ $seo['url'] }}">
            <meta head-key="og:image" property="og:image" content="{{ $seo['image'] }}">
            <meta head-key="twitter:card" name="twitter:card" content="summary_large_image">
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        @if (! empty($seo['jsonLd']))
            <script type="application/ld+json">{!! json_encode($seo['jsonLd'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endif
    </body>
</html>
