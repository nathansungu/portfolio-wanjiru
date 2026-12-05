<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A client quote shown on the home page. Nothing references it, so it is hard-deleted.
 *
 * @property int $id
 * @property string $quote
 * @property string $name
 * @property string $role
 * @property bool $is_published
 * @property int $sort_order
 */
#[Fillable(['quote', 'name', 'role', 'is_published', 'sort_order'])]
class Testimonial extends Model
{
    use HasFactory;

    /** The home page shows this many published testimonials, in order. */
    public const HOME_LIMIT = 6;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @param  Builder<self>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
