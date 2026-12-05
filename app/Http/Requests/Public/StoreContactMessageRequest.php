<?php

namespace App\Http\Requests\Public;

use App\DTOs\Contact\SendContactMessageData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function toData(): SendContactMessageData
    {
        $data = $this->validated();

        return new SendContactMessageData(
            name: $data['name'],
            email: $data['email'],
            message: $data['message'],
        );
    }
}
