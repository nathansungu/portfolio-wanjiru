<?php

namespace App\Services;

use App\DTOs\Booking\DayData;
use App\DTOs\Booking\SlotData;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Models\BlockedDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Computes which hourly slots can be booked. Single source of truth for the
 * public booking page and its checks; the window length comes from BookingWindow.
 */
class AvailabilityService
{
    /** @var Collection<int, AvailabilityRule>|null */
    private ?Collection $rules = null;

    /** @var array<string, true>|null */
    private ?array $blocked = null;

    /** @var array<string, true>|null */
    private ?array $booked = null;

    public function __construct(private BookingWindow $window) {}

    public function firstBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays((int) config('booking.min_days_ahead'));
    }

    public function lastBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays($this->window->days());
    }

    /**
     * @return list<DayData>
     */
    public function days(): array
    {
        $days = [];

        for ($d = $this->firstBookableDate(); $d <= $this->lastBookableDate(); $d = $d->addDay()) {
            $days[] = new DayData(
                date: $d->format('Y-m-d'),
                label: $d->format('D j M'),
                hasFree: $this->freeHours($d) !== [],
            );
        }

        return $days;
    }

    /**
     * Every slot offered on a date, flagged available or taken. Empty if the
     * day is outside the window, disabled or blocked.
     *
     * @return list<SlotData>
     */
    public function slotsFor(CarbonImmutable $date): array
    {
        if (! $this->inWindow($date)) {
            return [];
        }

        return array_map(
            fn (int $hour) => new SlotData(
                time: sprintf('%02d:00', $hour),
                available: $this->isFree($date->setTime($hour, 0)),
            ),
            $this->offeredHours($date),
        );
    }

    public function isAvailable(CarbonImmutable $startsAt): bool
    {
        return $this->inWindow($startsAt)
            && $startsAt->minute === 0
            && in_array($startsAt->hour, $this->offeredHours($startsAt), true)
            && $this->isFree($startsAt);
    }

    /**
     * The owner booking for a client (e.g. over the phone) may pick any future
     * whole hour up to a year ahead, including same-day, outside working hours
     * and blocked days. It must still never land on another appointment.
     */
    public function isOpenForOwner(CarbonImmutable $startsAt): bool
    {
        return $startsAt->minute === 0
            && $startsAt->isFuture()
            && $startsAt <= CarbonImmutable::today()->addYear()->endOfDay()
            && ! Appointment::query()
                ->where('status', AppointmentStatus::Confirmed)
                ->where('starts_at', $startsAt)
                ->exists();
    }

    /**
     * Start times ('Y-m-d H:i') of every upcoming confirmed appointment, so the
     * owner's booking form can grey out taken hours.
     *
     * @return list<string>
     */
    public function upcomingBookedStarts(): array
    {
        return Appointment::upcoming()
            ->orderBy('starts_at')
            ->pluck('starts_at')
            ->map(fn ($d) => $d->format('Y-m-d H:i'))
            ->all();
    }

    /** @return list<string> upcoming blocked dates as Y-m-d */
    public function upcomingBlockedDates(): array
    {
        return BlockedDate::where('date', '>=', today())
            ->orderBy('date')
            ->get()
            ->map(fn (BlockedDate $b) => $b->date->format('Y-m-d'))
            ->all();
    }

    public function nextFreeSlot(): ?CarbonImmutable
    {
        for ($d = $this->firstBookableDate(); $d <= $this->lastBookableDate(); $d = $d->addDay()) {
            $hours = $this->freeHours($d);

            if ($hours !== []) {
                return $d->setTime($hours[0], 0);
            }
        }

        return null;
    }

    private function inWindow(CarbonImmutable $date): bool
    {
        $day = $date->startOfDay();

        return $day >= $this->firstBookableDate() && $day <= $this->lastBookableDate();
    }

    /**
     * Hours the owner works that day (rule enabled, not blocked, minus lunch).
     *
     * @return list<int>
     */
    private function offeredHours(CarbonImmutable $date): array
    {
        $rule = $this->rules()->get($date->dayOfWeek);

        if (! $rule || ! $rule->enabled || isset($this->blocked()[$date->format('Y-m-d')])) {
            return [];
        }

        $lunch = (int) config('booking.lunch_hour');

        return array_values(array_filter(
            range($rule->start_hour, $rule->end_hour - 1),
            fn (int $h) => $h !== $lunch,
        ));
    }

    /**
     * @return list<int>
     */
    private function freeHours(CarbonImmutable $date): array
    {
        return array_values(array_filter(
            $this->offeredHours($date),
            fn (int $h) => $this->isFree($date->setTime($h, 0)),
        ));
    }

    private function isFree(CarbonImmutable $startsAt): bool
    {
        return ! isset($this->booked()[$startsAt->format('Y-m-d H:i')]);
    }

    /** @return Collection<int, AvailabilityRule> */
    private function rules(): Collection
    {
        return $this->rules ??= AvailabilityRule::all()->keyBy('day_of_week');
    }

    /** @return array<string, true> */
    private function blocked(): array
    {
        return $this->blocked ??= BlockedDate::query()
            ->whereBetween('date', [$this->firstBookableDate()->toDateString(), $this->lastBookableDate()->toDateString()])
            ->get()
            ->mapWithKeys(fn (BlockedDate $b) => [$b->date->format('Y-m-d') => true])
            ->all();
    }

    /** @return array<string, true> */
    private function booked(): array
    {
        return $this->booked ??= Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->whereBetween('starts_at', [$this->firstBookableDate()->startOfDay(), $this->lastBookableDate()->endOfDay()])
            ->pluck('starts_at')
            ->mapWithKeys(fn ($d) => [$d->format('Y-m-d H:i') => true])
            ->all();
    }
}
