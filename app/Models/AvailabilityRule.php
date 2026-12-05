<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $day_of_week 0 = Sunday
 * @property bool $enabled
 * @property int $start_hour
 * @property int $end_hour
 */
#[Fillable(['day_of_week', 'enabled', 'start_hour', 'end_hour'])]
class AvailabilityRule extends Model
{
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'enabled' => 'boolean',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
        ];
    }
}
