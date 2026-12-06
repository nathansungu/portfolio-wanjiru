<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $email
 * @property string $token
 * @property Carbon $subscribed_at
 * @property Carbon|null $confirmed_at set when the owner of the address clicked the emailed link
 * @property Carbon|null $unsubscribed_at
 * @property Carbon|null $confirmation_sent_at last confirmation email (re-send limit)
 */
#[Fillable(['email', 'token', 'subscribed_at', 'confirmed_at', 'unsubscribed_at', 'confirmation_sent_at'])]
class Subscriber extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    /** Receives campaigns: confirmed and not unsubscribed. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /** Active subscribers who confirmed after the given moment (they missed a campaign sent then). */
    public function scopeActiveSince(Builder $query, CarbonInterface $moment): void
    {
        $query->active()->where('confirmed_at', '>', $moment);
    }

    /** Admin list filter: pending, subscribed or unsubscribed (see status()). */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        match ($status) {
            'unsubscribed' => $query->whereNotNull('unsubscribed_at'),
            'pending' => $query->whereNull('unsubscribed_at')->whereNull('confirmed_at'),
            'subscribed' => $query->active(),
            default => null,
        };
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function status(): string
    {
        return match (true) {
            $this->unsubscribed_at !== null => 'unsubscribed',
            $this->confirmed_at === null => 'pending',
            default => 'subscribed',
        };
    }
}
