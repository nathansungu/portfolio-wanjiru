<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property AppointmentType $type
 * @property int $duration_minutes
 * @property MeetingMode $mode
 * @property CarbonInterface $starts_at
 * @property string|null $notes
 * @property AppointmentStatus $status
 * @property int|null $recorded_by
 * @property CarbonInterface|null $active_slot
 * @property bool $wants_reminders
 * @property CarbonInterface|null $reminder_24h_sent_at
 * @property CarbonInterface|null $reminder_1h_sent_at
 * @property CarbonInterface|null $cancelled_at
 */
#[Fillable([
    'user_id', 'name', 'email', 'phone', 'type', 'duration_minutes', 'mode', 'starts_at',
    'notes', 'status', 'active_slot', 'wants_reminders', 'cancelled_at', 'recorded_by',
])]
class Appointment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => AppointmentType::class,
            'mode' => MeetingMode::class,
            'status' => AppointmentStatus::class,
            'starts_at' => 'datetime',
            'active_slot' => 'datetime',
            'wants_reminders' => 'boolean',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_1h_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True when the owner booked this on the client's behalf. */
    public function wasRecordedByOwner(): bool
    {
        return $this->recorded_by !== null;
    }

    /** @param  Builder<self>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', AppointmentStatus::Confirmed)->where('starts_at', '>=', now());
    }

    public function endsAt(): CarbonInterface
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    public function isCancellable(): bool
    {
        return $this->status === AppointmentStatus::Confirmed && $this->starts_at->isFuture();
    }

    public function googleCalendarUrl(): string
    {
        $fmt = fn (CarbonInterface $d) => $d->copy()->setTimezone('Africa/Nairobi')->format('Ymd\THis');

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->type->label().' with Wanjiru Kamau',
            'dates' => $fmt($this->starts_at).'/'.$fmt($this->endsAt()),
            'ctz' => 'Africa/Nairobi',
            'details' => $this->mode->label(),
        ]);
    }
}
