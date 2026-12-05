<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'ORD-'.Str::upper(Str::random(8)),
            'user_id' => User::factory(),
            'total_kes' => 0,
            'payment_method' => PaymentMethod::Mpesa,
            'phone' => '0712345678',
            'status' => OrderStatus::Paid,
            'payment_reference' => 'DEMO-'.Str::upper(Str::random(8)),
            'paid_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status, 'paid_at' => $status === OrderStatus::Paid ? now() : null]);
    }
}
