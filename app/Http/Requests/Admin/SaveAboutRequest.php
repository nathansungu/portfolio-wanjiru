<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Site\SaveAboutData;
use App\Rules\UploadableImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveAboutRequest extends FormRequest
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
            'lead' => ['required', 'string', 'max:400'],
            'story' => ['required', 'string', 'max:6000'],
            'credentials' => ['present', 'array', 'max:12'],
            'credentials.*' => ['required', 'string', 'max:120'],
            'stats' => ['nullable', 'array', 'max:4'],
            'stats.*.value' => ['required', 'string', 'max:12'],
            'stats.*.label' => ['required', 'string', 'max:40'],
            'photo' => UploadableImage::rules(),
            'banner' => UploadableImage::rules(),
        ];
    }

    public function toData(): SaveAboutData
    {
        $d = $this->validated();

        return new SaveAboutData(
            lead: trim($d['lead']),
            story: trim($d['story']),
            credentials: array_values(array_map('trim', $d['credentials'])),
            stats: isset($d['stats']) ? array_values(array_map(
                fn (array $s) => ['value' => trim($s['value']), 'label' => trim($s['label'])],
                $d['stats'],
            )) : null,
            photo: $this->file('photo'),
            banner: $this->file('banner'),
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...UploadableImage::messages('photo', 'photo'), ...UploadableImage::messages('banner', 'banner photo')];
    }
}
