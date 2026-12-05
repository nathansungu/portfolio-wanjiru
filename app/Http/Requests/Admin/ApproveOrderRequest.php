<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Shop\ApproveOrderData;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveOrderRequest extends FormRequest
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
            'payment_method' => ['required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::manual()))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function toData(): ApproveOrderData
    {
        $d = $this->validated();

        return new ApproveOrderData(
            PaymentMethod::from($d['payment_method']),
            filled($d['reference'] ?? null) ? trim($d['reference']) : null,
            filled($d['notes'] ?? null) ? trim($d['notes']) : null,
        );
    }
}
