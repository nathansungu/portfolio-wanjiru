<?php

namespace App\Http\Requests\Admin;

use App\Services\LeadMagnet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveLeadMagnetRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            // A file is only required the first time.
            'file' => [app(LeadMagnet::class)->path() ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }
}
