<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Shop\ManualOrderData;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualOrderRequest extends FormRequest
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
            // Always an existing client: new ones are added first ("Add new user").
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Client->value)->whereNull('deleted_at')],
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'payment' => ['required', Rule::in(['paid', 'prompt'])],
            'payment_method' => ['exclude_unless:payment,paid', 'required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::manual()))],
            'reference' => ['exclude_unless:payment,paid', 'nullable', 'string', 'max:100'],
            // Kenyan mobile: 07xx / 01xx / +2547xx / 2547xx. Required to send the M-Pesa prompt.
            'phone' => ['nullable', 'required_if:payment,prompt', 'regex:/^(\+?254|0)[17]\d{8}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Choose a client.',
            'user_id.exists' => 'Choose a client from the list.',
            'book_ids.required' => 'Choose at least one book.',
            'book_ids.*.exists' => 'One of the books is no longer available.',
            'phone.required_if' => 'Enter the M-Pesa phone number to send the prompt to.',
            'phone.regex' => 'Enter a valid Kenyan phone number, e.g. 0712 345 678.',
            'payment_method.required' => 'Choose how the client paid.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => preg_replace('/[\s-]+/', '', (string) $this->input('phone'))]);
        }
    }

    public function toData(): ManualOrderData
    {
        $d = $this->validated();
        $paid = $d['payment'] === 'paid';

        return new ManualOrderData(
            userId: (int) $d['user_id'],
            phone: $d['phone'] ?? null,
            bookIds: array_values(array_map('intval', $d['book_ids'])),
            alreadyPaid: $paid,
            method: $paid ? PaymentMethod::from($d['payment_method']) : PaymentMethod::Mpesa,
            reference: filled($d['reference'] ?? null) ? trim($d['reference']) : null,
            notes: filled($d['notes'] ?? null) ? trim($d['notes']) : null,
        );
    }
}
