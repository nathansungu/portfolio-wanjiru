<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Shop\AddToCart;
use App\Actions\Shop\RemoveFromCart;
use App\DTOs\Shop\BookData;
use App\Enums\AddToCartResult;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request, CartService $cart): Response
    {
        $books = $cart->books($request->user());

        return Inertia::render('portal/cart', [
            'books' => BookData::collect($books),
            'totalKes' => (int) $books->sum('price_kes'),
        ]);
    }

    public function add(Request $request, Book $book, AddToCart $action): RedirectResponse
    {
        $result = $action->handle($request->user(), $book);

        [$type, $message] = match ($result) {
            AddToCartResult::Added => ['success', 'Added to cart.'],
            AddToCartResult::AlreadyInCart => ['info', 'Already in your cart.'],
            AddToCartResult::AlreadyOwned => ['info', 'Already in your library.'],
            AddToCartResult::Unavailable => ['error', 'This book is not available.'],
        };

        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return $request->boolean('buy_now') && $result !== AddToCartResult::Unavailable
            ? redirect()->route('portal.cart.index')
            : back();
    }

    public function remove(Book $book, RemoveFromCart $action): RedirectResponse
    {
        $action->handle($book);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Removed from cart.']);

        return back();
    }
}
