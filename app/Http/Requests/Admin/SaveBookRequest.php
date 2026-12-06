<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Shop\SaveBookData;
use App\Rules\UploadableImage;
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
            // Any photo; it is cropped to 3:4 on save (no SVG: it can carry scripts).
            'cover' => UploadableImage::rules(),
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
        return UploadableImage::messages('cover', 'cover');
    }
}
