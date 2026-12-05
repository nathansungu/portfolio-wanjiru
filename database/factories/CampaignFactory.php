<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(4),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => CampaignStatus::Draft,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn () => ['status' => CampaignStatus::Sent, 'sent_at' => now(), 'recipient_count' => 1]);
    }
}
