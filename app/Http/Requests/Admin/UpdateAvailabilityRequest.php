<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Booking\UpdateAvailabilityData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'days' => ['required', 'array', 'size:7'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.enabled' => ['required', 'boolean'],
            'days.*.start_hour' => ['required', 'integer', 'between:6,20'],
            'days.*.end_hour' => ['required', 'integer', 'between:7,21', 'gt:days.*.start_hour'],
        ];
    }

    public function toData(): UpdateAvailabilityData
    {
        return new UpdateAvailabilityData(
            collect($this->validated('days'))->map(fn (array $d) => [
                'day_of_week' => (int) $d['day_of_week'],
                'enabled' => (bool) $d['enabled'],
                'start_hour' => (int) $d['start_hour'],
                'end_hour' => (int) $d['end_hour'],
            ])->all(),
        );
    }
}
