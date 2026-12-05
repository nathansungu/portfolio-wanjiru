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

test('cover validation rejects svg, non-images, oversized and tiny files', function (UploadedFile $file) {
    $this->actingAs($this->owner)->post(route('admin.books.store'), coverPayload(['cover' => $file]))->assertSessionHasErrors('cover');

    expect(Book::count())->toBe(0);
})->with([
    'svg' => fn () => UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'),
    'pdf' => fn () => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    'too big' => fn () => UploadedFile::fake()->image('big.jpg', 900, 1200)->size(5000),
    'too small' => fn () => UploadedFile::fake()->image('tiny.jpg', 100, 100),
]);

test('clients cannot upload covers', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.books.update', $book), coverPayload(['cover' => UploadedFile::fake()->image('c.jpg', 600, 800)]))
        ->assertForbidden();

    expect($book->fresh()->cover_path)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});
