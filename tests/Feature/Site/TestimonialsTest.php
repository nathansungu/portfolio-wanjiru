<?php

use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

function testimonialPayload(array $o = []): array
{
    return array_merge(['quote' => 'Clear and on time.', 'name' => 'Amina K.', 'role' => 'Founder', 'is_published' => true], $o);
}

beforeEach(fn () => $this->owner = User::factory()->owner()->create());

test('the owner sees testimonials in order', function () {
    $b = Testimonial::factory()->create(['sort_order' => 2, 'name' => 'B']);
    $a = Testimonial::factory()->hidden()->create(['sort_order' => 1, 'name' => 'A']);

    $this->actingAs($this->owner)->get(route('admin.testimonials.index'))
        ->assertOk()
        ->assertInertia(fn ($p) => $p->component('admin/testimonials/index')
            ->where('testimonials.0.id', $a->id)->where('testimonials.0.published', false)
            ->where('testimonials.1.id', $b->id)
            ->where('homeLimit', Testimonial::HOME_LIMIT));
});

test('the owner can add a testimonial at the end of the list', function () {
    Testimonial::factory()->create(['sort_order' => 5]);

    $this->actingAs($this->owner)->post(route('admin.testimonials.store'), testimonialPayload(['quote' => '  Trimmed.  ', 'role' => null]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(Testimonial::latest('id')->first())
        ->quote->toBe('Trimmed.')->role->toBe('')->sort_order->toBe(6)->is_published->toBeTrue();
});

test('the owner can edit a testimonial', function () {
    $t = Testimonial::factory()->create();

    $this->actingAs($this->owner)->put(route('admin.testimonials.update', $t), testimonialPayload(['name' => 'New Name', 'is_published' => false]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($t->fresh())->name->toBe('New Name')->quote->toBe('Clear and on time.')->is_published->toBeFalse();
});

test('testimonial validation', function () {
    $this->actingAs($this->owner)->post(route('admin.testimonials.store'), testimonialPayload([
        'quote' => '', 'name' => str_repeat('x', 61), 'role' => str_repeat('x', 81), 'is_published' => 'maybe',
    ]))->assertSessionHasErrors(['quote', 'name', 'role', 'is_published']);

    $this->actingAs($this->owner)->post(route('admin.testimonials.store'), testimonialPayload(['quote' => str_repeat('x', 301)]))
        ->assertSessionHasErrors('quote');

    expect(Testimonial::count())->toBe(0);
});

test('the owner can show and hide a testimonial', function () {
    $t = Testimonial::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.testimonials.publish', $t), ['published' => false])->assertRedirect();
    expect($t->fresh()->is_published)->toBeFalse();

    $this->actingAs($this->owner)->patch(route('admin.testimonials.publish', $t), ['published' => true]);
    expect($t->fresh()->is_published)->toBeTrue();
});

test('moving swaps neighbours and is a no-op at the ends', function () {
    [$a, $b, $c] = [
        Testimonial::factory()->create(['sort_order' => 0]),
        Testimonial::factory()->create(['sort_order' => 0]), // a legacy tie must not block moves
        Testimonial::factory()->create(['sort_order' => 3]),
    ];
    $order = fn () => Testimonial::ordered()->pluck('id')->all();

    $this->actingAs($this->owner)->patch(route('admin.testimonials.move', $c), ['direction' => 'up'])->assertRedirect();
    expect($order())->toBe([$a->id, $c->id, $b->id]);

    $this->actingAs($this->owner)->patch(route('admin.testimonials.move', $a), ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->actingAs($this->owner)->patch(route('admin.testimonials.move', $c), ['direction' => 'up']);
    $this->actingAs($this->owner)->patch(route('admin.testimonials.move', $b), ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->actingAs($this->owner)->patch(route('admin.testimonials.move', $a), ['direction' => 'sideways'])
        ->assertSessionHasErrors('direction');
});

test('the owner can delete a testimonial', function () {
    $t = Testimonial::factory()->create();

    $this->actingAs($this->owner)->delete(route('admin.testimonials.destroy', $t))->assertRedirect();

    expect(Testimonial::find($t->id))->toBeNull();
});

test('the home page shows published testimonials in order, up to the limit', function () {
    $hidden = Testimonial::factory()->hidden()->create(['sort_order' => 0]);
    $shown = collect(range(1, Testimonial::HOME_LIMIT + 1))
        ->map(fn ($i) => Testimonial::factory()->create(['sort_order' => $i]));

    $this->get(route('home'))->assertInertia(fn ($p) => $p
        ->has('testimonials', Testimonial::HOME_LIMIT)
        ->where('testimonials.0', [
            'id' => $shown[0]->id, 'quote' => $shown[0]->quote, 'name' => $shown[0]->name,
            'role' => $shown[0]->role, 'published' => true,
        ])
        ->where('testimonials', fn ($list) => collect($list)->pluck('id')->doesntContain($hidden->id)));
});

test('the home page has no testimonials when none are published', function () {
    Testimonial::factory()->hidden()->create();

    $this->get(route('home'))->assertInertia(fn ($p) => $p->has('testimonials', 0));
});

test('clients and guests cannot manage testimonials', function () {
    $t = Testimonial::factory()->create();
    $client = User::factory()->create();

    $this->actingAs($client)->get(route('admin.testimonials.index'))->assertForbidden();
    $this->actingAs($client)->post(route('admin.testimonials.store'), testimonialPayload())->assertForbidden();
    $this->actingAs($client)->put(route('admin.testimonials.update', $t), testimonialPayload(['name' => 'Hacked']))->assertForbidden();
    $this->actingAs($client)->patch(route('admin.testimonials.publish', $t), ['published' => false])->assertForbidden();
    $this->actingAs($client)->patch(route('admin.testimonials.move', $t), ['direction' => 'up'])->assertForbidden();
    $this->actingAs($client)->delete(route('admin.testimonials.destroy', $t))->assertForbidden();

    auth()->logout();
    $this->post(route('admin.testimonials.store'), testimonialPayload())->assertRedirect(route('login'));

    expect($t->fresh())->name->not->toBe('Hacked')->is_published->toBeTrue()
        ->and(Testimonial::count())->toBe(1);
});

test('seeding never adds testimonials, which must be real client quotes', function () {
    config(['portfolio.owner.email' => null]);
    $this->seed(DatabaseSeeder::class);

    expect(Testimonial::count())->toBe(0);
});

test('the migration carries saved testimonials over from site settings', function () {
    $migration = require database_path('migrations/2026_12_07_000100_create_testimonials_table.php');
    $migration->down();

    SiteSetting::create(['key' => 'about.testimonials', 'value' => json_encode([
        ['quote' => 'First.', 'name' => 'One', 'role' => 'CEO'],
        ['quote' => 'Second.', 'name' => 'Two', 'role' => ''],
    ])]);

    $migration->up();

    expect(DB::table('testimonials')->orderBy('sort_order')->pluck('name')->all())->toBe(['One', 'Two'])
        ->and(SiteSetting::where('key', 'about.testimonials')->exists())->toBeFalse();
});
