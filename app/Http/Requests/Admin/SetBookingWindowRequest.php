<?php

namespace App\Http\Requests\Admin;

use App\Services\BookingWindow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetBookingWindowRequest extends FormRequest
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
        return ['days' => ['required', 'integer', Rule::in(app(BookingWindow::class)->options())]];
    }

    public function days(): int
    {
        return (int) $this->validated('days');
    }
}
