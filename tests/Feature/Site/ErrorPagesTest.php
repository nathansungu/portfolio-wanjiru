<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Post;
use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

test('an unknown URL shows the themed 404 page with a 404 status', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn ($p) => $p
            ->component('public/error')
            ->where('status', 404)
            ->where('seo.index', false)
            ->where('auth.user', null));
});

test('a signed-in user gets the same page, with their account in the shared props', function () {
    $client = User::factory()->create();

    $this->actingAs($client)->get('/nope')
        ->assertNotFound()
        ->assertInertia(fn ($p) => $p->component('public/error')->where('auth.user.id', $client->id));
});

test('a missing blog post shows the themed 404 page, not a modal-only HTML page', function () {
    $this->get(route('blog.show', 'no-such-post'))->assertNotFound()->assertInertia(fn ($p) => $p->where('status', 404));

    $draft = Post::factory()->create(['published_at' => null]);
    $this->get(route('blog.show', $draft))->assertNotFound()->assertInertia(fn ($p) => $p->component('public/error'));
});

test('Inertia visits to a missing page get an Inertia response, so no modal appears', function () {
    $version = app(HandleInertiaRequests::class)->version(request());

    $this->get('/missing', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version, 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'public/error');
});

test('forbidden pages are themed too', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertInertia(fn ($p) => $p->component('public/error')->where('status', 403));
});

test('server errors show the themed 500 page when debug is off', function () {
    config(['app.debug' => false]);
    Route::get('/boom', fn () => throw new RuntimeException('Kaboom'))->middleware('web');

    $this->get('/boom')
        ->assertStatus(500)
        ->assertInertia(fn ($p) => $p->component('public/error')->where('status', 500))
        ->assertDontSee('Kaboom');
});

test('server errors keep the debug page while debugging', function () {
    config(['app.debug' => true]);
    Route::get('/boom', fn () => throw new RuntimeException('Kaboom'))->middleware('web');

    $response = $this->get('/boom')->assertStatus(500);
    expect($response->headers->get('X-Inertia'))->toBeNull();
});

test('an expired form sends the visitor back with a toast', function () {
    Route::post('/expired', fn () => throw new TokenMismatchException)->middleware('web');

    $this->from('/contact')->post('/expired')->assertRedirect('/contact');
});

test('JSON requests still get JSON errors', function () {
    $this->getJson('/nope')->assertNotFound()->assertJsonStructure(['message']);
});

test('the static fallback pages render without the app', function () {
    expect(view('errors.404')->render())->toContain('This page could not be found')
        ->and(view('errors.500')->render())->toContain('Something went wrong on our side')
        ->and(view('errors.503')->render())->toContain('Back in a few minutes');
});
