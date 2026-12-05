<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quote' => fake()->sentence(12),
            'name' => fake()->firstName().' '.fake()->randomLetter().'.',
            'role' => fake()->jobTitle(),
            'is_published' => true,
            'sort_order' => fn () => (int) Testimonial::max('sort_order') + 1,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_published' => false]);
    }
}
