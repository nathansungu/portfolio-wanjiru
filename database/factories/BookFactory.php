<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($title),
            'title' => Str::title($title),
            'category' => fake()->randomElement(['Tax', 'Bookkeeping', 'Audit', 'Planning']),
            'description' => fake()->sentence(),
            'price_kes' => fake()->numberBetween(8, 25) * 100,
            'pages' => fake()->numberBetween(40, 90),
            'cover_color' => '#1F2A37',
            'inclusions' => ['Chapter one', 'Templates'],
            'file_path' => null,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }

    public function withFile(): static
    {
        return $this->state(fn () => ['file_path' => 'books/test-'.Str::random(6).'.pdf']);
    }
}
