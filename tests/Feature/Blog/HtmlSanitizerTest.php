<?php

use App\Services\HtmlSanitizer;

beforeEach(fn () => $this->s = new HtmlSanitizer);

test('allowed formatting is preserved', function () {
    $html = '<h2>Title</h2><p>Some <strong>bold</strong> and <em>italic</em> text.</p><ul><li>One</li></ul><blockquote>Quote</blockquote>';

    expect($this->s->clean($html))->toBe($html);
});

test('scripts, handlers and dangerous elements are removed', function (string $dirty, string $mustNotContain) {
    expect($this->s->clean($dirty))->not->toContain($mustNotContain);
})->with([
    'script tag' => ['<p>Hi</p><script>alert(1)</script>', '<script'],
    'script body' => ['<p>Hi</p><script>alert(1)</script>', 'alert(1)'],
    'inline handler' => ['<p onclick="steal()">Hi</p>', 'onclick'],
    'img onerror' => ['<img src=x onerror="steal()">', 'onerror'],
    'iframe' => ['<iframe src="https://evil.example"></iframe>', '<iframe'],
    'style attr' => ['<p style="position:fixed">Hi</p>', 'style='],
    'javascript link' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
    'data link' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', 'data:'],
    'svg' => ['<svg onload="x()"></svg>', '<svg'],
]);

test('safe links are kept and hardened', function () {
    $out = $this->s->clean('<a href="https://example.com/page">Read</a>');

    expect($out)->toContain('href="https://example.com/page"')
        ->and($out)->toContain('nofollow')->toContain('noopener')->toContain('noreferrer')
        ->and($out)->toContain('target="_blank"');
});

test('mailto links are allowed', function () {
    expect($this->s->clean('<a href="mailto:a@b.co">Mail</a>'))->toContain('mailto:a@b.co');
});

test('broken markup is repaired and empty paragraphs dropped', function () {
    expect($this->s->clean('<p>Open <strong>bold'))->toBe('<p>Open <strong>bold</strong></p>')
        ->and($this->s->clean('<p></p>'))->toBe('');
});
