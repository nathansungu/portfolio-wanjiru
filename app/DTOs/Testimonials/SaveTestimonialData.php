<?php

namespace App\DTOs\Testimonials;

final readonly class SaveTestimonialData
{
    public function __construct(
        public string $quote,
        public string $name,
        public string $role,
        public bool $published,
    ) {}
}
