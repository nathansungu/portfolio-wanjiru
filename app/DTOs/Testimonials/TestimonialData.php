<?php

namespace App\DTOs\Testimonials;

use App\Models\Testimonial;

final readonly class TestimonialData
{
    public function __construct(
        public int $id,
        public string $quote,
        public string $name,
        public string $role,
        public bool $published,
    ) {}

    public static function fromModel(Testimonial $t): self
    {
        return new self($t->id, $t->quote, $t->name, $t->role, $t->is_published);
    }

    /**
     * @param  iterable<Testimonial>  $testimonials
     * @return list<self>
     */
    public static function collect(iterable $testimonials): array
    {
        $out = [];
        foreach ($testimonials as $t) {
            $out[] = self::fromModel($t);
        }

        return $out;
    }

    /** @return array{id: int, quote: string, name: string, role: string, published: bool} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'quote' => $this->quote, 'name' => $this->name, 'role' => $this->role, 'published' => $this->published];
    }
}
