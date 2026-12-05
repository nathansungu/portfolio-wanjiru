<?php

namespace App\Http\Requests\Portal;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class DownloadBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Book $book */
        $book = $this->route('book');

        return $this->user()?->can('download', $book) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
