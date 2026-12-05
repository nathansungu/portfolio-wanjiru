<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class UniqueSlug
{
    /**
     * Slug for $text that no row of $model already uses ("title", "title-2", ...).
     *
     * @param  class-string<Model>  $model
     */
    public function for(string $text, string $model, string $fallback = 'item'): string
    {
        $base = Str::slug($text) ?: $fallback;
        $slug = $base;

        $query = fn () => in_array(SoftDeletes::class, class_uses_recursive($model), true)
            ? $model::withTrashed()
            : $model::query();

        for ($i = 2; $query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
