<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $service_id
 * @property string $service_name
 * @property int $price_kes
 * @property string|null $notes
 * @property RequestStatus $status
 * @property int|null $recorded_by
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'service_id', 'service_name', 'price_kes', 'notes', 'status', 'recorded_by'])]
class ServiceRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'price_kes' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True when the owner created this request on the client's behalf. */
    public function wasRecordedByOwner(): bool
    {
        return $this->recorded_by !== null;
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
}
