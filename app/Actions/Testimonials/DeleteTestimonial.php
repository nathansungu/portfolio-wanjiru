<?php

namespace App\Actions\Testimonials;

use App\Models\Testimonial;

class DeleteTestimonial
{
    /** Hard delete: nothing references a testimonial. Hiding it is the reversible option. */
    public function handle(Testimonial $testimonial): void
    {
        $testimonial->delete();
    }
}
