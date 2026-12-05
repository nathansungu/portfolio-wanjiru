<?php

use App\Models\AvailabilityRule;
use App\Models\BlockedDate;
use App\Models\User;

function weekPayload(array $overrides = []): array
{
    return collect(range(0, 6))->map(fn ($d) => array_merge([
        'day_of_week' => $d, 'enabled' => $d >= 1 && $d <= 5, 'start_hour' => 9, 'end_hour' => 17,
    ], $overrides[$d] ?? []))->all();
}

test('availability defaults to Monday to Friday 9 to 5', function () {
    expect(AvailabilityRule::where('enabled', true)->pluck('day_of_week')->all())->toBe([1, 2, 3, 4, 5]);
});

test('the owner can view and update availability', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('admin.availability.edit'))
        ->assertOk()->assertInertia(fn ($p) => $p->has('rules', 7)->where('lunchHour', 13));

    $this->actingAs($owner)->put(route('admin.availability.update'), ['days' => weekPayload([6 => ['enabled' => true, 'start_hour' => 10, 'end_hour' => 14]])])
        ->assertRedirect();

    expect(AvailabilityRule::where('day_of_week', 6)->first())
        ->enabled->toBeTrue()->start_hour->toBe(10)->end_hour->toBe(14);
});

test('availability validation rejects end before start', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->put(route('admin.availability.update'), ['days' => weekPayload([1 => ['start_hour' => 15, 'end_hour' => 10]])])
        ->assertSessionHasErrors('days.1.end_hour');
});

test('the owner can block and unblock dates', function () {
    $owner = User::factory()->owner()->create();
    $date = today()->addDays(5)->format('Y-m-d');

    $this->actingAs($owner)->post(route('admin.availability.blocked.store'), ['date' => $date])->assertRedirect();
    expect(BlockedDate::count())->toBe(1);

    $this->actingAs($owner)->post(route('admin.availability.blocked.store'), ['date' => $date])->assertSessionHasErrors('date');
    $this->actingAs($owner)->post(route('admin.availability.blocked.store'), ['date' => today()->subDay()->format('Y-m-d')])->assertSessionHasErrors('date');

    $this->actingAs($owner)->delete(route('admin.availability.blocked.destroy', BlockedDate::first()))->assertRedirect();
    expect(BlockedDate::count())->toBe(0);
});

test('clients and guests cannot change availability', function () {
    $this->put(route('admin.availability.update'), ['days' => weekPayload()])->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->put(route('admin.availability.update'), ['days' => weekPayload()])->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.availability.blocked.store'), ['date' => today()->addDay()->format('Y-m-d')])->assertForbidden();
});
