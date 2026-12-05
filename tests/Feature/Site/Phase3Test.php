<?php

use App\Mail\AppointmentConfirmed;
use App\Mail\ConfirmSubscriptionMail;
use App\Mail\LeadMagnetMail;
use App\Models\Appointment;
use App\Models\Book;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\LeadMagnet;
use App\Support\IcsCalendar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// ---- public phone / WhatsApp from the owner's account

test('the owner phone becomes the public phone and WhatsApp number', function () {
    $owner = User::factory()->owner()->create();

    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('contact', null));

    $this->actingAs($owner)
        ->patch(route('profile.update'), ['name' => $owner->name, 'email' => $owner->email, 'phone' => '0712 345 678'])
        ->assertSessionHasNoErrors();

    expect($owner->fresh()->phone)->toBe('254712345678');

    auth()->logout();
    $this->get(route('about'))->assertInertia(fn ($p) => $p
        ->where('contact.phone', '+254 712 345 678')
        ->where('contact.phoneHref', 'tel:+254712345678')
        ->where('contact.whatsapp', 'https://wa.me/254712345678'));
});

test('a client phone is never published', function () {
    User::factory()->owner()->create();
    $client = User::factory()->create();

    $this->actingAs($client)->patch(route('profile.update'), ['name' => 'C', 'email' => $client->email, 'phone' => '0722000111']);

    auth()->logout();
    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('contact', null));
});

test('profile phone numbers are validated and optional', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'A', 'email' => $user->email, 'phone' => '12345'])
        ->assertSessionHasErrors('phone');

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'A', 'email' => $user->email, 'phone' => ''])
        ->assertSessionHasNoErrors();
    expect($user->fresh()->phone)->toBeNull();
});

// ---- structured data

test('public pages carry JSON-LD for the business and the page', function () {
    $book = Book::factory()->create(['price_kes' => 1500]);

    $html = $this->get(route('shop.show', $book))->assertOk()->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);
    $graph = json_decode($m[1] ?? '{}', true)['@graph'] ?? [];
    $types = array_column($graph, '@type');

    expect($types)->toContain('AccountingService', 'BreadcrumbList', 'Product');
    $product = collect($graph)->firstWhere('@type', 'Product');
    expect($product['offers']['price'])->toBe(1500)->and($product['offers']['priceCurrency'])->toBe('KES');
});

test('private pages carry no JSON-LD', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('portal.orders.index'))
        ->assertDontSee('application/ld+json', false);
});

// ---- booking calendar invite

test('the booking confirmation email attaches an .ics invite', function () {
    $appointment = Appointment::factory()->create();

    $mail = new AppointmentConfirmed($appointment);
    $ics = IcsCalendar::forAppointment($appointment);

    expect($mail->attachments())->toHaveCount(1)
        ->and($ics)->toContain('BEGIN:VEVENT')
        ->toContain('DTSTART:'.$appointment->starts_at->copy()->utc()->format('Ymd\THis\Z'))
        ->toContain('UID:appointment-'.$appointment->id.'@');
});

// ---- free download for subscribers

test('the owner can upload a free download and confirmed subscribers get it', function () {
    Storage::fake('local');
    Mail::fake();
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('admin.promotions.magnet.save'), ['title' => 'KRA checklist', 'file' => UploadedFile::fake()->create('c.pdf', 100, 'application/pdf')])
        ->assertSessionHasNoErrors();
    auth()->logout();

    $s = Subscriber::factory()->pending()->create();
    $this->get((new ConfirmSubscriptionMail($s))->confirmUrl())
        ->assertInertia(fn ($p) => $p->where('download.title', 'KRA checklist'));

    Mail::assertQueued(LeadMagnetMail::class, fn ($m) => $m->hasTo($s->email));

    $this->get(app(LeadMagnet::class)->downloadUrl())->assertOk()->assertDownload('kra-checklist.pdf');
});

test('the free download needs a valid signature and is hidden until uploaded', function () {
    Storage::fake('local');
    Mail::fake();

    $this->get(route('newsletter.magnet'))->assertForbidden();

    $s = Subscriber::factory()->pending()->create();
    $this->get((new ConfirmSubscriptionMail($s))->confirmUrl())->assertInertia(fn ($p) => $p->where('download', null));
    Mail::assertNotQueued(LeadMagnetMail::class);
});

test('only the owner can manage the free download', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.promotions.magnet.save'), ['title' => 'x'])
        ->assertForbidden();
});

// ---- blog covers

test('a post cover is stored with responsive copies and used for sharing', function () {
    Storage::fake('public');
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post(route('admin.posts.store'), [
        'title' => 'VAT basics', 'category' => 'Tax', 'body' => '<p>Hi</p>', 'publish' => true,
        'cover' => UploadedFile::fake()->image('c.jpg', 1200, 630),
    ])->assertSessionHasNoErrors();

    $post = Post::sole();
    expect($post->cover_path)->not->toBeNull();

    $this->get(route('blog.show', $post))->assertInertia(fn ($p) => $p
        ->where('post.coverUrl', fn ($u) => str_starts_with($u, '/storage/posts/'))
        ->where('seo.image', fn ($u) => str_contains($u, '/storage/posts/')));

    // Edit (multipart POST spoofing PUT) and remove the cover.
    $this->post(route('admin.posts.update', $post), [
        '_method' => 'put', 'title' => 'VAT basics', 'category' => 'Tax', 'body' => '<p>Hi</p>', 'publish' => true, 'remove_cover' => true,
    ])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($post->cover_path);
    expect($post->fresh()->cover_path)->toBeNull();
});
