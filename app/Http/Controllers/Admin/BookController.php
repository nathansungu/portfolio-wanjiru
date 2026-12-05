<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Shop\DeleteBook;
use App\Actions\Shop\SaveBook;
use App\Actions\Shop\SetBookPublished;
use App\DTOs\Shop\BookData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\SaveBookRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    private const CATEGORIES = ['Tax', 'Bookkeeping', 'Audit', 'Planning', 'General'];

    public function index(): Response
    {
        return Inertia::render('admin/books/index', [
            'books' => BookData::collect(Book::latest('id')->get()),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/books/form', ['book' => null, 'categories' => self::CATEGORIES]);
    }

    public function store(SaveBookRequest $request, SaveBook $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Book added.']);

        return redirect()->route('admin.books.index');
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('admin/books/form', ['book' => BookData::fromModel($book), 'categories' => self::CATEGORIES]);
    }

    public function update(SaveBookRequest $request, Book $book, SaveBook $action): RedirectResponse
    {
        $action->handle($request->toData(), $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Book saved.']);

        return redirect()->route('admin.books.index');
    }

    public function publish(Request $request, Book $book, SetBookPublished $action): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $action->handle($book, $request->boolean('published'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.']);

        return back();
    }

    public function destroy(OwnerActionRequest $request, Book $book, DeleteBook $action): RedirectResponse
    {
        $action->handle($book);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Book deleted.']);

        return back();
    }
}
