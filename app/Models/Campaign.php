<?php

namespace App\Models;

use App\Enums\CampaignStatus;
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
 * @property Carbon $created_at
 */
#[Fillable(['subject', 'body', 'status', 'recipient_count', 'sent_at'])]
class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === CampaignStatus::Draft;
    }
}
