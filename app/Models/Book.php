<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $category
 * @property string $description
 * @property int $price_kes
 * @property int $pages
 * @property string $cover_color
 * @property string|null $cover_path
 * @property list<string> $inclusions
 * @property string|null $file_path
 * @property bool $is_published
 */
#[Fillable(['slug', 'title', 'category', 'description', 'price_kes', 'pages', 'cover_color', 'cover_path', 'inclusions', 'file_path', 'is_published'])]
class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'price_kes' => 'integer',
            'pages' => 'integer',
            'inclusions' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Books the user has paid for.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->whereIn('id', OrderItem::query()
            ->select('book_id')
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::Paid)));
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
