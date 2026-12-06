<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Clients\NewClientData;
use App\Support\KenyanPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The owner adding a client account by hand. */
class StoreClientRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail) {
                if (! KenyanPhone::isValid((string) $value)) {
                    $fail('Enter a Kenyan mobile number, e.g. 0712 345 678.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'A user with this email already exists. Search for them instead.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function toData(): NewClientData
    {
        $d = $this->validated();

        return new NewClientData(
            name: $d['name'],
            email: $d['email'],
            phone: filled($d['phone'] ?? null) ? $d['phone'] : null,
        );
    }
}
