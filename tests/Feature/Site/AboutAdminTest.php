<?php

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->owner = User::factory()->owner()->create();
});

function aboutPayload(array $o = []): array
{
    return array_merge(['lead' => 'New lead.', 'story' => "Para one.\n\nPara two.", 'credentials' => ['CPA(K)', 'MBA']], $o);
}

test('public pages fall back to the config copy when nothing is saved', function () {
    $this->get(route('about'))->assertInertia(fn ($p) => $p
        ->where('about.lead', config('about.lead'))->where('about.photoUrl', null)->has('about.story', 3));
});

test('the owner can edit the about copy and it appears on about and home', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload())->assertSessionHasNoErrors();

    $this->get(route('about'))->assertInertia(fn ($p) => $p
        ->where('about.lead', 'New lead.')->where('about.story', ['Para one.', 'Para two.'])->where('about.credentials', ['CPA(K)', 'MBA']));
    auth()->logout();
    $this->get(route('home'))->assertInertia(fn ($p) => $p->where('about.lead', 'New lead.'));
});

test('the edit page is prefilled from the fallback', function () {
    $this->actingAs($this->owner)->get(route('admin.about.edit'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('admin/about')->where('about.lead', config('about.lead')));
});

test('validation', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['lead' => '', 'story' => '', 'credentials' => ['', 'ok']]))
        ->assertSessionHasErrors(['lead', 'story', 'credentials.0']);
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['lead' => str_repeat('a', 401)]))->assertSessionHasErrors('lead');
});

test('uploading a photo stores it, replaces the old one and shows on public pages', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['photo' => UploadedFile::fake()->image('a.jpg', 400, 400)]))->assertSessionHasNoErrors();
    $first = SiteSetting::find('profile.photo')->value;
    Storage::disk('public')->assertExists($first);

    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['photo' => UploadedFile::fake()->image('b.png', 400, 400)]));
    $second = SiteSetting::find('profile.photo')->value;

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('about.photoUrl', Storage::disk('public')->url($second)));
});

test('saving text without a photo keeps the existing photo', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['photo' => UploadedFile::fake()->image('a.jpg', 400, 400)]));
    $path = SiteSetting::find('profile.photo')->value;

    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['lead' => 'Changed']));

    expect(SiteSetting::find('profile.photo')->value)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('only real small-enough images are accepted', function () {
    foreach ([
        UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'),
        UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->createWithContent('x.png', 'not a png'),
        UploadedFile::fake()->image('big.jpg', 400, 400)->size(16000),
    ] as $file) {
        $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['photo' => $file]))->assertSessionHasErrors('photo');
    }

    expect(SiteSetting::find('profile.photo'))->toBeNull();
});

test('the photo can be removed and the placeholder returns', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['photo' => UploadedFile::fake()->image('a.jpg', 400, 400)]));
    $path = SiteSetting::find('profile.photo')->value;

    $this->actingAs($this->owner)->delete(route('admin.about.photo.destroy'))->assertRedirect();

    Storage::disk('public')->assertMissing($path);
    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('about.photoUrl', null));
});

test('script text is stored as plain text and never as markup', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload(['lead' => '<script>alert(1)</script>']));

    // Rendered by React as escaped text; the API payload is a plain string.
    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('about.lead', '<script>alert(1)</script>'));
});

test('clients and guests cannot touch the about page', function () {
    $client = User::factory()->create();
    $calls = [
        fn ($t) => $t->get(route('admin.about.edit')),
        fn ($t) => $t->post(route('admin.about.update'), aboutPayload()),
        fn ($t) => $t->delete(route('admin.about.photo.destroy')),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    expect(SiteSetting::count())->toBe(0);
});

test('the owner can edit the home page figures', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.about.update'), aboutPayload(['stats' => [['value' => '15+', 'label' => 'years in practice']]]))
        ->assertSessionHasNoErrors();

    auth()->logout();
    $this->get(route('home'))->assertInertia(fn ($p) => $p
        ->where('about.stats', [['value' => '15+', 'label' => 'years in practice']]));
});

test('saving without figures keeps the current ones', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload());

    auth()->logout();
    $this->get(route('home'))->assertInertia(fn ($p) => $p->where('about.stats', config('about.stats')));
});

test('home page figures are validated', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.about.update'), aboutPayload(['stats' => [['value' => '', 'label' => 'x']]]))
        ->assertSessionHasErrors('stats.0.value');
});

test('the profile photo URL is root-relative so it works on any host', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload([
        'photo' => UploadedFile::fake()->image('me.jpg', 400, 400),
    ]));

    $this->get(route('about'))->assertInertia(fn ($p) => $p
        ->where('about.photoUrl', fn ($url) => str_starts_with($url, '/storage/profile/')));
});

test('profile photo uploads get responsive webp copies that are removed with it', function () {
    $this->actingAs($this->owner)->post(route('admin.about.update'), aboutPayload([
        'photo' => UploadedFile::fake()->image('me.jpg', 1200, 1440),
    ]));

    $path = SiteSetting::where('key', 'profile.photo')->value('value');
    $base = preg_replace('/\.jpg$/', '', $path);
    foreach ([320, 640, 960] as $w) {
        Storage::disk('public')->assertExists("{$base}-{$w}.webp");
    }

    $this->get(route('about'))->assertInertia(fn ($p) => $p
        ->where('about.photoSrcSet', fn ($s) => str_contains($s, '-640.webp 640w')));

    $this->delete(route('admin.about.photo.destroy'));
    Storage::disk('public')->assertMissing("{$base}-640.webp");
});
