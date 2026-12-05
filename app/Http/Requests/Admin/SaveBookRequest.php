<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Shop\SaveBookData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveBookRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:40'],
            'price_kes' => ['required', 'integer', 'min:1', 'max:10000000'],
            'pages' => ['required', 'integer', 'min:0', 'max:5000'],
            'description' => ['required', 'string', 'max:2000'],
            'inclusions' => ['required', 'array', 'min:1', 'max:15'],
            'inclusions.*' => ['required', 'string', 'max:160'],
            'is_published' => ['required', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            // Raster only (no SVG: it can carry scripts). Portrait 3:4 looks best.
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=300,min_height=400'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): SaveBookData
    {
        $d = $this->validated();

        return new SaveBookData(
            title: trim($d['title']),
            category: trim($d['category']),
            priceKes: (int) $d['price_kes'],
            pages: (int) $d['pages'],
            description: trim($d['description']),
            inclusions: array_values(array_map('trim', $d['inclusions'])),
            published: (bool) $d['is_published'],
            file: $this->file('file'),
            cover: $this->file('cover'),
            removeCover: (bool) ($d['remove_cover'] ?? false),
        );
    }

    public function messages(): array
    {
        return [
            'cover.image' => 'The cover must be a JPG, PNG or WebP image.',
            'cover.mimes' => 'The cover must be a JPG, PNG or WebP image.',
            'cover.max' => 'The cover must be 4 MB or smaller.',
            'cover.dimensions' => 'The cover must be at least 300 × 400 pixels.',
        ];
    }
}
