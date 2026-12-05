<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Newsletter\SaveCampaignData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveCampaignRequest extends FormRequest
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
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:200000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $validator->errors()->has('body') && trim(strip_tags((string) $this->input('body'))) === '') {
                    $validator->errors()->add('body', 'Write something in the message body.');
                }
            },
        ];
    }

    public function toData(): SaveCampaignData
    {
        $d = $this->validated();

        return new SaveCampaignData(trim($d['subject']), $d['body']);
    }
}
