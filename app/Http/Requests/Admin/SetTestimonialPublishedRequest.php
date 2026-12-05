<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SetTestimonialPublishedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return ['published' => ['required', 'boolean']];
    }

    public function published(): bool
    {
        return (bool) $this->validated('published');
    }
}
