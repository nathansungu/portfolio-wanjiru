<?php

use App\Models\Book;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function coverPayload(array $o = []): array
{
    return array_merge([
        'title' => 'Payroll Basics', 'category' => 'Tax', 'price_kes' => 1400, 'pages' => 50,
        'description' => 'How payroll works.', 'inclusions' => ['PAYE tables'], 'is_published' => true,
    ], $o);
}

beforeEach(function () {
    Storage::fake('public');
    $this->owner = User::factory()->owner()->create();
});

test('the owner can upload a cover, which gets resized copies and a public url', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.books.store'), coverPayload(['cover' => UploadedFile::fake()->image('c.jpg', 900, 1200)]))
        ->assertSessionHasNoErrors();

    $book = Book::firstOrFail();

    expect($book->cover_path)->toStartWith('covers/');
    Storage::disk('public')->assertExists($book->cover_path);
    Storage::disk('public')->assertExists(preg_replace('/\.[^.]+$/', '', $book->cover_path).'-320.webp');

    $this->get(route('shop.show', $book->slug))->assertInertia(fn ($p) => $p
        ->where('book.coverUrl', Storage::disk('public')->url($book->cover_path))
        ->where('book.coverSrcSet', fn ($s) => str_contains((string) $s, '320w'))
        ->missing('book.coverPath'));
});

test('replacing a cover deletes the old file and removing it falls back to the drawn cover', function () {
    $this->actingAs($this->owner)->post(route('admin.books.store'), coverPayload(['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)]));
    $book = Book::firstOrFail();
    $first = $book->cover_path;

    $this->actingAs($this->owner)->post(route('admin.books.update', $book), coverPayload(['cover' => UploadedFile::fake()->image('b.png', 600, 800)]))->assertSessionHasNoErrors();
    $second = $book->fresh()->cover_path;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    // A plain edit keeps the cover.
    $this->actingAs($this->owner)->post(route('admin.books.update', $book), coverPayload(['title' => 'New title']));
    expect($book->fresh()->cover_path)->toBe($second);

    $this->actingAs($this->owner)->post(route('admin.books.update', $book), coverPayload(['remove_cover' => true]))->assertSessionHasNoErrors();

    expect($book->fresh()->cover_path)->toBeNull();
    Storage::disk('public')->assertMissing($second);

    $this->get(route('shop.show', $book->slug))->assertInertia(fn ($p) => $p->where('book.coverUrl', null)->where('book.coverColor', $book->cover_color));
});

test('cover validation rejects svg, non-images, unreadable and oversized files', function (UploadedFile $file) {
    $this->actingAs($this->owner)->post(route('admin.books.store'), coverPayload(['cover' => $file]))->assertSessionHasErrors('cover');

    expect(Book::count())->toBe(0);
})->with([
    'svg' => fn () => UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'),
    'pdf' => fn () => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    'not really an image' => fn () => UploadedFile::fake()->createWithContent('x.jpg', 'definitely not a jpeg'),
    'too big' => fn () => UploadedFile::fake()->image('big.jpg', 900, 1200)->size(16000),
]);

test('any size or shape is accepted and cropped to a 3:4 jpeg, never upscaled', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.books.store'), coverPayload(['cover' => UploadedFile::fake()->image('wide.png', 2000, 1000)]))
        ->assertSessionHasNoErrors();

    $path = Book::firstOrFail()->cover_path;
    expect($path)->toEndWith('.jpg');
    [$w, $h, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect([$w, $h, $type])->toBe([750, 1000, IMAGETYPE_JPEG]);

    $base = preg_replace('/\.jpg$/', '', $path);
    expect(getimagesizefromstring(Storage::disk('public')->get("{$base}-320.webp"))[0])->toBe(320);
    expect(getimagesizefromstring(Storage::disk('public')->get("{$base}-640.webp"))[0])->toBe(640);
    Storage::disk('public')->assertMissing("{$base}-960.webp"); // wider than the crop

    // A tiny image is fine too (the form warns that it may look blurry).
    $this->actingAs($this->owner)
        ->post(route('admin.books.update', Book::firstOrFail()), coverPayload(['cover' => UploadedFile::fake()->image('tiny.gif', 90, 120)]))
        ->assertSessionHasNoErrors();
    expect(getimagesizefromstring(Storage::disk('public')->get(Book::firstOrFail()->cover_path))[0])->toBe(90);
});

test('clients cannot upload covers', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.books.update', $book), coverPayload(['cover' => UploadedFile::fake()->image('c.jpg', 600, 800)]))
        ->assertForbidden();

    expect($book->fresh()->cover_path)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('photos:variants re-crops covers uploaded before cropping existed', function () {
    Storage::disk('public')->put('covers/old.png', UploadedFile::fake()->image('old.png', 1000, 1000)->getContent());
    $book = Book::factory()->create(['cover_path' => 'covers/old.png']);

    $this->artisan('photos:variants')->assertSuccessful();

    $path = $book->fresh()->cover_path;
    expect($path)->toStartWith('covers/')->toEndWith('.jpg');
    Storage::disk('public')->assertMissing('covers/old.png');
    expect(array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2))->toBe([750, 1000]);
});
