<?php

namespace App\Http\Requests\Public;

use App\DTOs\Shop\ShopFilterData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BrowseShopRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', 'in:new,price_asc,price_desc'],
        ];
    }

    public function toData(): ShopFilterData
    {
        $d = $this->validated();

        return new ShopFilterData(
            query: trim($d['q'] ?? ''),
            category: $d['category'] ?? 'All',
            sort: $d['sort'] ?? 'new',
        );
    }
}
