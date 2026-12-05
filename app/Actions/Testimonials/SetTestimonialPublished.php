<?php

namespace App\Actions\Testimonials;

use App\Models\Testimonial;

class SetTestimonialPublished
{
    public function handle(Testimonial $testimonial, bool $published): void
    {
        $testimonial->update(['is_published' => $published]);
    }
}
