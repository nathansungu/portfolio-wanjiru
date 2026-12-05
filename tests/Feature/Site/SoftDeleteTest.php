<?php

use App\Enums\OrderStatus;
use App\Models\Appointment;
use App\Models\Book;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Post;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CartService;
use App\Services\UniqueSlug;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->owner = User::factory()->owner()->create());

test('deleting a book hides it everywhere but only soft deletes the row', function () {
    $book = Book::factory()->create(['slug' => 'gone']);

    $this->actingAs($this->owner)->delete(route('admin.books.destroy', $book))->assertRedirect();

    $this->assertSoftDeleted($book);
    $this->get(route('shop.show', 'gone'))->assertNotFound();
    $this->get(route('shop.index'))->assertInertia(fn ($p) => $p->has('books', 0));
    $this->actingAs($this->owner)->get(route('admin.books.index'))->assertInertia(fn ($p) => $p->has('books', 0));
});

test('a deleted book cannot be added to a cart or bought', function () {
    $client = User::factory()->create();
    $book = Book::factory()->create();
    $this->actingAs($client)->post(route('portal.cart.add', $book));
    $book->delete();

    expect(app(CartService::class)->books($client))->toHaveCount(0);
    $this->actingAs($client)->post(route('portal.cart.add', $book))->assertNotFound();
});

test('buyers keep their library entry and download after the owner deletes the book', function () {
    Storage::fake('local');
    Storage::disk('local')->put('books/g.pdf', 'pdf');
    $client = User::factory()->create();
    $book = Book::factory()->create(['file_path' => 'books/g.pdf']);
    $order = Order::factory()->for($client)->status(OrderStatus::Paid)->create();
    $order->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price_kes' => 100]);

    $book->delete();

    $this->actingAs($client)->get(route('portal.dashboard'))->assertInertia(fn ($p) => $p->has('library', 1));
    $this->actingAs($client)->get(route('portal.library.download', $book->slug))->assertOk();
    expect($order->fresh()->items->first()->book->id)->toBe($book->id);
});

test('slugs of soft-deleted rows are never reused', function () {
    $book = Book::factory()->create(['slug' => 'taken']);
    $book->delete();
    $post = Post::factory()->create(['slug' => 'old-post']);
    $post->delete();

    expect(app(UniqueSlug::class)->for('Taken', Book::class))->toBe('taken-2')
        ->and(app(UniqueSlug::class)->for('Old post', Post::class))->toBe('old-post-2');
});

test('deleting a service keeps existing requests intact', function () {
    $service = Service::factory()->create();
    $request = ServiceRequest::factory()->for($service)->create();

    $this->actingAs($this->owner)->delete(route('admin.services.destroy', $service))->assertRedirect();

    $this->assertSoftDeleted($service);
    expect($request->fresh()->service->id)->toBe($service->id);
    $this->get(route('services.show', $service))->assertNotFound();
    $this->actingAs($this->owner)->get(route('admin.requests.index'))->assertOk();
});

test('blog posts are soft deleted', function () {
    $post = Post::factory()->create();

    $this->actingAs($this->owner)->delete(route('admin.posts.destroy', $post))->assertRedirect();

    $this->assertSoftDeleted($post);
    $this->get(route('blog.show', $post))->assertNotFound();
});

test('only draft campaigns can be deleted', function () {
    $draft = Campaign::factory()->create();
    $sent = Campaign::factory()->sent()->create();

    $this->actingAs($this->owner)->delete(route('admin.promotions.destroy', $draft))->assertRedirect();
    $this->actingAs($this->owner)->delete(route('admin.promotions.destroy', $sent))->assertStatus(422);

    $this->assertSoftDeleted($draft);
    $this->assertNotSoftDeleted($sent);
});

test('deleting an account keeps orders and appointments but scrubs the person', function () {
    $user = User::factory()->create(['email' => 'real@example.com', 'name' => 'Real Person']);
    $order = Order::factory()->for($user)->status(OrderStatus::Paid)->create();
    $appointment = Appointment::factory()->for($user)->create();

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect();

    $this->assertSoftDeleted($user);
    expect($order->fresh())->not->toBeNull()
        ->and($appointment->fresh())->not->toBeNull()
        ->and($user->fresh()->email)->not->toContain('real@')
        ->and($user->fresh()->name)->toBe('Deleted user');
});

test('a deleted account cannot log in and the email can be registered again', function () {
    $user = User::factory()->create(['email' => 'again@example.com']);
    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

    $this->post(route('login'), ['email' => 'again@example.com', 'password' => 'password'])->assertSessionHasErrors();
    $this->assertGuest();

    $this->post(route('register'), ['name' => 'New', 'email' => 'again@example.com', 'password' => 'a-Strong-pass-123!', 'password_confirmation' => 'a-Strong-pass-123!'])
        ->assertSessionHasNoErrors();
    expect(User::where('email', 'again@example.com')->count())->toBe(1);
});

test('the owner account cannot be deleted from the UI', function () {
    $this->actingAs($this->owner)->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();

    $this->assertNotSoftDeleted($this->owner);
});

test('clients and guests cannot delete catalogue items', function () {
    $client = User::factory()->create();
    $book = Book::factory()->create();
    $service = Service::factory()->create();
    $campaign = Campaign::factory()->create();

    foreach ([route('admin.books.destroy', $book), route('admin.services.destroy', $service), route('admin.promotions.destroy', $campaign)] as $url) {
        $this->delete($url)->assertRedirect(route('login'));
        $this->actingAs($client)->delete($url)->assertForbidden();
        auth()->logout();
    }

    expect(Book::count() + Service::count() + Campaign::count())->toBe(3);
});
