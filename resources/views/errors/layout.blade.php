{{--
    Static fallback for error pages. Normally App\Support\ErrorPage renders the
    themed Inertia page (resources/js/pages/public/error.tsx); this is only used
    when that cannot render (e.g. the database or the built assets are broken),
    so it needs nothing but this file: inline CSS, no Vite, no database.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root { --bg: #f4f2f9; --fg: #1f2540; --muted: #5d6482; --card: #fff; --border: #d9d5e6; --brand: #4a70c0; --brand-strong: #37589f; --cta: #e39a76; --header: #232c52; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #12162a; --fg: #ebeefa; --muted: #a3a9c6; --card: #1b2038; --border: #2f3656; --brand: #6b8fd9; --brand-strong: #9db8ec; --cta: #e8ad90; --header: #0f1326; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); color: var(--fg); font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        header { background: var(--header); color: #fff; padding: 1rem 1.25rem; font-family: Newsreader, Georgia, serif; font-size: 1.15rem; font-weight: 600; }
        header a { color: inherit; text-decoration: none; }
        main { flex: 1; display: grid; place-items: center; padding: 3rem 1.25rem; position: relative; overflow: hidden; isolation: isolate; }
        main::before, main::after { content: ""; position: absolute; z-index: -1; border-radius: 9999px; filter: blur(60px); }
        main::before { width: 22rem; height: 22rem; top: -6rem; right: -4rem; background: color-mix(in oklab, var(--brand) 25%, transparent); }
        main::after { width: 20rem; height: 20rem; bottom: -8rem; left: -4rem; background: color-mix(in oklab, var(--cta) 25%, transparent); }
        .box { max-width: 36rem; text-align: center; }
        .code { margin: 0; font-family: Newsreader, Georgia, serif; font-weight: 600; font-size: clamp(5rem, 18vw, 8rem); line-height: 1; background: linear-gradient(135deg, var(--brand-strong), var(--cta)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { font-family: Newsreader, Georgia, serif; font-size: clamp(1.6rem, 4vw, 2.2rem); margin: 1rem 0 .75rem; }
        p { color: var(--muted); line-height: 1.6; margin: 0 0 1.75rem; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; }
        .btn { display: inline-flex; align-items: center; padding: .7rem 1.25rem; border-radius: .5rem; font-weight: 600; text-decoration: none; border: 1px solid var(--border); color: var(--fg); background: var(--card); cursor: pointer; font: inherit; }
        .btn-brand { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
    </style>
</head>
<body>
    <header><a href="/">{{ config('app.name') }}</a></header>
    <main>
        <div class="box">
            <p class="code" aria-hidden="true">@yield('code')</p>
            <h1><span style="position:absolute;left:-9999px">Error @yield('code'): </span>@yield('title')</h1>
            <p>@yield('message')</p>
            <div class="actions">@yield('actions')</div>
        </div>
    </main>
</body>
</html>
