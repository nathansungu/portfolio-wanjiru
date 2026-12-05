<?php

namespace App\Http\Requests\Portal;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class ViewOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order $order */
        $order = $this->route('order');

        return $this->user()?->can('view', $order) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
