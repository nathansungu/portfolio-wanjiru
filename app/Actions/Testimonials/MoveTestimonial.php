<?php

namespace App\Actions\Testimonials;

use App\Models\Testimonial;
use Illuminate\Support\Facades\DB;

class MoveTestimonial
{
    /** Swaps places with the neighbour above or below; a no-op at either end. */
    public function handle(Testimonial $testimonial, string $direction): void
    {
        DB::transaction(function () use ($testimonial, $direction) {
            $ids = Testimonial::ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($testimonial->id, $ids, true);
            $to = $direction === 'up' ? $from - 1 : $from + 1;

            if ($from === false || ! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            // Renumber everything so legacy ties in sort_order can never block a move.
            foreach ($ids as $position => $id) {
                Testimonial::whereKey($id)->update(['sort_order' => $position]);
            }
        });
    }
}
