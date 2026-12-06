<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $subject
 * @property string $body sanitized HTML
 * @property CampaignStatus $status
 * @property int $recipient_count
 * @property Carbon|null $sent_at
 * @property Carbon|null $topped_up_at last "send to new subscribers"
 * @property Carbon $created_at
 */
#[Fillable(['subject', 'body', 'status', 'recipient_count', 'sent_at', 'topped_up_at'])]
class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'sent_at' => 'datetime',
            'topped_up_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === CampaignStatus::Draft;
    }

    /**
     * Everyone active who confirmed before this moment has received the campaign;
     * "send to new subscribers" reaches those who confirmed after it. Null for drafts.
     */
    public function reachedUntil(): ?CarbonInterface
    {
        return $this->topped_up_at ?? $this->sent_at;
    }
}
