<?php

namespace App\Http\Requests\Portal;

use App\DTOs\Shop\CheckoutData;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Checkout is online only; manual methods are for the owner.
            'payment_method' => ['required', Rule::in([PaymentMethod::Mpesa->value])],
            // Kenyan mobile: 07xx / 01xx / +2547xx / 2547xx
            'phone' => ['required', 'regex:/^(\+?254|0)[17]\d{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Enter the M-Pesa phone number to pay from.',
            'phone.regex' => 'Enter a valid Kenyan phone number, e.g. 0712 345 678.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => preg_replace('/[\s-]+/', '', (string) $this->input('phone'))]);
        }
    }

    public function toData(): CheckoutData
    {
        $d = $this->validated();

        return new CheckoutData(PaymentMethod::from($d['payment_method']), $d['phone']);
    }
}
