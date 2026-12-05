<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Shop\SearchBooks;
use App\DTOs\Shop\BookData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BrowseShopRequest;
use App\Models\Book;
use App\Services\CartService;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    /** The signed-in catalogue: every product, searchable, with what the client already owns or carries. */
    public function index(BrowseShopRequest $request, SearchBooks $search, CartService $cart): Response
    {
        $filter = $request->toData();
        $owned = Book::withTrashed()->ownedBy($request->user())->pluck('id')->all();

        return Inertia::render('portal/shop', [
            'books' => $search->handle($filter)
                ->map(fn (Book $b) => BookData::fromModel($b, in_array($b->id, $owned, true), $cart->has($b)))
                ->values()
                ->all(),
            'categories' => Book::published()->distinct()->orderBy('category')->pluck('category')->all(),
            'filters' => ['q' => $filter->query, 'category' => $filter->category, 'sort' => $filter->sort],
        ]);
    }
}
