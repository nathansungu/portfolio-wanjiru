<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Services\SaveServiceData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Validates creating or editing a Service (the thing clients can request). */
class SaveServiceDetailsRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'price_kes' => ['required', 'integer', 'min:1', 'max:100000000'],
            'turnaround' => ['required', 'string', 'max:80'],
            'inclusions' => ['required', 'array', 'min:1', 'max:15'],
            'inclusions.*' => ['required', 'string', 'max:160'],
            'is_published' => ['required', 'boolean'],
        ];
    }

    public function toData(): SaveServiceData
    {
        $data = $this->validated();

        return new SaveServiceData(
            name: trim($data['name']),
            description: trim($data['description']),
            priceKes: (int) $data['price_kes'],
            turnaround: trim($data['turnaround']),
            inclusions: array_values(array_map('trim', $data['inclusions'])),
            published: (bool) $data['is_published'],
        );
    }
}
