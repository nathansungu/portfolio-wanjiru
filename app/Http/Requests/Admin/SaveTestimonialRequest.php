<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Testimonials\SaveTestimonialData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Validates the owner adding or editing a testimonial. */
class SaveTestimonialRequest extends FormRequest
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
            'quote' => ['required', 'string', 'max:300'],
            'name' => ['required', 'string', 'max:60'],
            'role' => ['nullable', 'string', 'max:80'],
            'is_published' => ['required', 'boolean'],
        ];
    }

    public function toData(): SaveTestimonialData
    {
        $d = $this->validated();

        return new SaveTestimonialData(
            quote: trim($d['quote']),
            name: trim($d['name']),
            role: trim($d['role'] ?? ''),
            published: (bool) $d['is_published'],
        );
    }
}
