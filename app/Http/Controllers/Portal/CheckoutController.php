<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Shop\Checkout;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\CheckoutRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, Checkout $action): RedirectResponse
    {
        $order = $action->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => $order->status === OrderStatus::Paid ? 'Payment received.' : 'Check your phone to approve the M-Pesa payment.']);

        return redirect()->route('portal.orders.show', $order);
    }
}
