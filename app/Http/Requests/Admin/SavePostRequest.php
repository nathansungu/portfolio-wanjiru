<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Blog\SavePostData;
use App\Rules\UploadableImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SavePostRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:200000'],
            'publish' => ['required', 'boolean'],
            'cover' => UploadableImage::rules(),
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $text = trim(strip_tags((string) $this->input('body')));

                if (! $validator->errors()->has('body') && $text === '') {
                    $validator->errors()->add('body', 'Write something in the post body.');
                }
            },
        ];
    }

    public function toData(): SavePostData
    {
        $data = $this->validated();

        return new SavePostData(
            title: trim($data['title']),
            category: trim($data['category']),
            body: $data['body'],
            publish: (bool) $data['publish'],
            cover: $this->file('cover'),
            removeCover: (bool) ($data['remove_cover'] ?? false),
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return UploadableImage::messages('cover', 'cover');
    }
}
