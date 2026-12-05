<?php

namespace App\Http\Controllers\Public;

use App\Actions\Shop\SearchBooks;
use App\DTOs\SeoData;
use App\DTOs\Shop\BookData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BrowseShopRequest;
use App\Models\Book;
use App\Services\CartService;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(BrowseShopRequest $request, SearchBooks $search): Response
    {
        $filter = $request->toData();

        $books = $search->handle($filter);

        return Inertia::render('public/shop/index', [
            'seo' => (new SeoData('Shop', 'Practical finance and tax toolkits, templates and guides for Kenyan business owners. Pay with M-Pesa and download instantly.'))->toArray(),
            'books' => BookData::collect($books),
            'categories' => Book::published()->distinct()->orderBy('category')->pluck('category')->all(),
            'filters' => ['q' => $filter->query, 'category' => $filter->category, 'sort' => $filter->sort],
        ]);
    }

    public function show(Request $request, Book $book, CartService $cart): Response
    {
        abort_unless($book->is_published, 404);

        $user = $request->user();

        return Inertia::render('public/shop/show', [
            'seo' => (new SeoData($book->title, $book->description, type: 'product', breadcrumbs: [['Shop', route('shop.index')], [$book->title, route('shop.show', $book)]], schema: [StructuredData::product($book)]))->toArray(),
            'book' => BookData::fromModel(
                $book,
                owned: $user ? Book::ownedBy($user)->whereKey($book->id)->exists() : false,
                inCart: $cart->has($book),
            ),
        ]);
    }

    /** Target of "Log in to add to cart": behind `auth`, so guests log in and land back on the book. */
    public function start(Book $book): RedirectResponse
    {
        return redirect()->route('shop.show', $book);
    }
}
