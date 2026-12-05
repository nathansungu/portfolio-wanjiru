<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->client = User::factory()->create();
    $this->book = Book::factory()->create(['file_path' => 'books/guide.pdf']);
    Storage::disk('local')->put('books/guide.pdf', '%PDF-1.4 fake');
});

function buy(User $user, Book $book, OrderStatus $status = OrderStatus::Paid): void
{
    $order = Order::factory()->for($user)->status($status)->create(['total_kes' => $book->price_kes]);
    $order->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price_kes' => $book->price_kes]);
}

test('a buyer can download the file', function () {
    buy($this->client, $this->book);

    $this->actingAs($this->client)->get(route('portal.library.download', $this->book))
        ->assertOk()->assertDownload(str($this->book->title)->slug().'.pdf');
});

test('non-buyers, guests and unpaid orders cannot download', function () {
    $this->get(route('portal.library.download', $this->book))->assertRedirect(route('login'));
    $this->actingAs($this->client)->get(route('portal.library.download', $this->book))->assertForbidden();

    buy($this->client, $this->book, OrderStatus::Pending);
    $this->actingAs($this->client)->get(route('portal.library.download', $this->book))->assertForbidden();

    buy($this->client, Book::factory()->create(), OrderStatus::Failed);
    $this->actingAs(User::factory()->create())->get(route('portal.library.download', $this->book))->assertForbidden();
});

test('someone elses purchase does not grant access', function () {
    buy(User::factory()->create(), $this->book);

    $this->actingAs($this->client)->get(route('portal.library.download', $this->book))->assertForbidden();
});

test('the owner can download any book', function () {
    $this->actingAs(User::factory()->owner()->create())->get(route('portal.library.download', $this->book))->assertOk();
});

test('a book without a file returns 404 even for a buyer', function () {
    $noFile = Book::factory()->create(['file_path' => null]);
    buy($this->client, $noFile);

    $this->actingAs($this->client)->get(route('portal.library.download', $noFile))->assertNotFound();
});

test('the library appears in the portal and only lists paid books', function () {
    buy($this->client, $this->book);
    buy($this->client, Book::factory()->create(), OrderStatus::Pending);

    $this->actingAs($this->client)->get(route('portal.dashboard'))->assertInertia(fn ($p) => $p
        ->has('library', 1)->where('library.0.id', $this->book->id));
});

test('files are never reachable from the public web root', function () {
    buy($this->client, $this->book);

    expect($this->get('/storage/books/guide.pdf')->status())->not->toBe(200);
    expect($this->get('/books/guide.pdf')->status())->toBe(404);
});

test('uploading a PDF stores it privately and replacing it deletes the old one', function () {
    $owner = User::factory()->owner()->create();
    $payload = ['title' => 'New Guide', 'category' => 'Tax', 'price_kes' => 1000, 'pages' => 40, 'description' => 'D', 'inclusions' => ['One'], 'is_published' => true];

    $this->actingAs($owner)->post(route('admin.books.store'), $payload + ['file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')])->assertRedirect();

    $book = Book::where('title', 'New Guide')->sole();
    Storage::disk('local')->assertExists($book->file_path);
    $old = $book->file_path;

    $this->actingAs($owner)->post(route('admin.books.update', $book), $payload + ['file' => UploadedFile::fake()->create('b.pdf', 100, 'application/pdf')])->assertRedirect();

    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($book->fresh()->file_path);
});

test('only PDFs are accepted', function () {
    $owner = User::factory()->owner()->create();
    $payload = ['title' => 'Bad', 'category' => 'Tax', 'price_kes' => 1000, 'pages' => 40, 'description' => 'D', 'inclusions' => ['One'], 'is_published' => true];

    $this->actingAs($owner)->post(route('admin.books.store'), $payload + ['file' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')])
        ->assertSessionHasErrors('file');
    $this->actingAs($owner)->post(route('admin.books.store'), $payload + ['file' => UploadedFile::fake()->create('x.html', 10, 'text/html')])
        ->assertSessionHasErrors('file');

    expect(Book::where('title', 'Bad')->exists())->toBeFalse();
});
