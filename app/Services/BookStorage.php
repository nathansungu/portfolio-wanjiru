<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Book PDFs live on the private `local` disk and are only served through a policy-checked route. */
class BookStorage
{
    private const DISK = 'local';

    public function store(UploadedFile $file): string
    {
        return $file->store('books', self::DISK);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function download(Book $book): StreamedResponse
    {
        abort_unless($book->hasFile() && Storage::disk(self::DISK)->exists($book->file_path), 404);

        return Storage::disk(self::DISK)->download($book->file_path, Str::slug($book->title).'.pdf');
    }
}
