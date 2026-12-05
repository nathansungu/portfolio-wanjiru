<?php

namespace App\Http\Controllers\Portal;

use App\DTOs\Shop\BookData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\DownloadBookRequest;
use App\Models\Book;
use App\Services\BookStorage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LibraryController extends Controller
{
    public function download(DownloadBookRequest $request, Book $book, BookStorage $storage): StreamedResponse
    {
        return $storage->download($book);
    }

    public function index(Request $request): Response
    {
        return Inertia::render('portal/library', [
            'library' => BookData::collect(Book::withTrashed()->ownedBy($request->user())->orderBy('title')->get()),
        ]);
    }
}
