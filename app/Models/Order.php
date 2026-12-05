<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property int $user_id
 * @property int $total_kes
 * @property PaymentMethod $payment_method
 * @property string|null $phone
 * @property OrderStatus $status
 * @property string|null $payment_reference
 * @property string|null $checkout_request_id
 * @property string|null $mpesa_receipt
 * @property string|null $failure_reason
 * @property int|null $recorded_by
 * @property string|null $notes
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 */
#[Fillable(['reference', 'user_id', 'total_kes', 'payment_method', 'phone', 'status', 'payment_reference', 'checkout_request_id', 'merchant_request_id', 'mpesa_receipt', 'failure_reason', 'recorded_by', 'notes', 'paid_at', 'cancelled_at'])]
class Order extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'total_kes' => 'integer',
            'payment_method' => PaymentMethod::class,
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Only an M-Pesa checkout that reached Safaricom can be queried. */
    public function canQueryGateway(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->payment_method === PaymentMethod::Mpesa
            && $this->checkout_request_id !== null;
    }

    public static function newReference(): string
    {
        do {
            $reference = 'ORD-'.Str::upper(Str::random(8));
        } while (self::where('reference', $reference)->exists());

        return $reference;
    }
}
