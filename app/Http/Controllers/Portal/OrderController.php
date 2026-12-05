<?php

namespace App\Http\Controllers\Portal;

use App\DTOs\PageMeta;
use App\DTOs\Shop\OrderData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\ViewOrderRequest;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function show(ViewOrderRequest $request, Order $order): Response
    {
        return Inertia::render('portal/order', [
            'order' => OrderData::fromModel($order->load(['items', 'user'])),
        ]);
    }

    public function index(Request $request): Response
    {
        $orders = $request->user()->orders()->with(['items', 'user'])->latest()->paginate(15);

        return Inertia::render('portal/orders', [
            'orders' => OrderData::collect($orders->items()),
            'page' => PageMeta::from($orders),
        ]);
    }
}
