<?php

namespace App\Actions\Testimonials;

use App\DTOs\Testimonials\SaveTestimonialData;
use App\Models\Testimonial;

class SaveTestimonial
{
    /** Creates a testimonial at the end of the list, or updates one in place. Plain text only; React escapes it. */
    public function handle(SaveTestimonialData $data, ?Testimonial $testimonial = null): Testimonial
    {
        $attributes = [
            'quote' => $data->quote,
            'name' => $data->name,
            'role' => $data->role,
            'is_published' => $data->published,
        ];

        if ($testimonial) {
            $testimonial->update($attributes);

            return $testimonial;
        }

        return Testimonial::create($attributes + [
            'sort_order' => (int) Testimonial::max('sort_order') + 1,
        ]);
    }
}
