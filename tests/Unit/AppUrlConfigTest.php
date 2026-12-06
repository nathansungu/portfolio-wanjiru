<?php

/** config/app.php must always give an absolute URL, or Wayfinder prefixes every link with the host as a path. */
function appUrlFor(string $value): string
{
    $previous = getenv('APP_URL');
    putenv("APP_URL={$value}");
    $_ENV['APP_URL'] = $_SERVER['APP_URL'] = $value;

    try {
        return (require dirname(__DIR__, 2).'/config/app.php')['url'];
    } finally {
        putenv($previous === false ? 'APP_URL' : "APP_URL={$previous}");
        unset($_ENV['APP_URL'], $_SERVER['APP_URL']);
    }
}

test('a bare host gets https so it is never treated as a path', function () {
    expect(appUrlFor('portfolio.bucenta.co.ke'))->toBe('https://portfolio.bucenta.co.ke')
        ->and(parse_url(appUrlFor('portfolio.bucenta.co.ke'), PHP_URL_PATH))->toBeNull();
});

test('a full URL is kept, minus a trailing slash', function () {
    expect(appUrlFor('https://portfolio.bucenta.co.ke/'))->toBe('https://portfolio.bucenta.co.ke')
        ->and(appUrlFor('http://localhost'))->toBe('http://localhost')
        ->and(appUrlFor(' HTTP://example.test '))->toBe('HTTP://example.test');
});
