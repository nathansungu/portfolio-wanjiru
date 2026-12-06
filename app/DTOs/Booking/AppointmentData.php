<?php

namespace App\DTOs\Booking;

use App\Models\Appointment;

final readonly class AppointmentData
{
    public function __construct(
        public int $id,
        public string $type,
        public int $durationMinutes,
        public string $mode,
        public string $when,
        public string $date,
        public string $time,
        public string $status,
        public string $statusLabel,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $notes,
        public bool $canCancel,
        public string $calendarUrl,
        public bool $addedByOwner,
    ) {}

    public static function fromModel(Appointment $a): self
    {
        return new self(
            id: $a->id,
            type: $a->type->label(),
            durationMinutes: $a->duration_minutes,
            mode: $a->mode->label(),
            when: $a->starts_at->format('D j M, H:i'),
            date: $a->starts_at->format('Y-m-d'),
            time: $a->starts_at->format('H:i'),
            status: $a->status->value,
            statusLabel: $a->status->label(),
            name: $a->name,
            email: $a->email,
            phone: $a->phone,
            notes: $a->notes,
            canCancel: $a->isCancellable(),
            calendarUrl: $a->googleCalendarUrl(),
            addedByOwner: $a->wasRecordedByOwner(),
        );
    }

    /**
     * @param  iterable<Appointment>  $appointments
     * @return list<self>
     */
    public static function collect(iterable $appointments): array
    {
        $out = [];
        foreach ($appointments as $a) {
            $out[] = self::fromModel($a);
        }

        return $out;
    }
}
