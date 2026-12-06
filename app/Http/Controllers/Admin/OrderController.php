<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Shop\ApproveOrder;
use App\Actions\Shop\CancelOrder;
use App\Actions\Shop\CheckOrderPayment;
use App\Actions\Shop\CreateManualOrder;
use App\Actions\Shop\ResendOrderReceipt;
use App\DTOs\PageMeta;
use App\DTOs\Shop\ClientOptionData;
use App\DTOs\Shop\OrderData;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOrderRequest;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\StoreManualOrderRequest;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(): Response
    {
        $orders = Order::with(['items', 'user', 'recorder'])->latest()->paginate(20);

        return Inertia::render('admin/orders/index', [
            'orders' => OrderData::collect($orders->items(), forOwner: true),
            'page' => PageMeta::from($orders),
            'manualMethods' => self::manualMethods(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/orders/create', [
            'books' => Book::published()->orderBy('title')->get(['id', 'title', 'price_kes'])
                ->map(fn (Book $b) => ['id' => $b->id, 'title' => $b->title, 'priceKes' => $b->price_kes])->all(),
            'clients' => ClientOptionData::allClients(),
            // ?client=ID preselects a client (from the Clients page).
            'selectedClientId' => $request->integer('client') ?: null,
            'manualMethods' => self::manualMethods(),
        ]);
    }

    public function store(StoreManualOrderRequest $request, CreateManualOrder $action): RedirectResponse
    {
        $order = $action->handle($request->toData(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => $order->status === OrderStatus::Paid
            ? "Order {$order->reference} recorded as paid."
            : "Order {$order->reference} created. M-Pesa prompt sent to {$order->phone}."]);

        return redirect()->route('admin.orders.index');
    }

    public function approve(ApproveOrderRequest $request, Order $order, ApproveOrder $action): RedirectResponse
    {
        $done = $action->handle($order, $request->toData(), $request->user());

        Inertia::flash('toast', $done
            ? ['type' => 'success', 'message' => "Order {$order->reference} marked as paid."]
            : ['type' => 'error', 'message' => 'Only pending or failed orders can be marked as paid.']);

        return back();
    }

    public function check(OwnerActionRequest $request, Order $order, CheckOrderPayment $action): RedirectResponse
    {
        $message = match ($action->handle($order)) {
            PaymentOutcome::Paid => ['type' => 'success', 'message' => 'M-Pesa confirmed the payment. The order is paid.'],
            PaymentOutcome::Failed => ['type' => 'error', 'message' => 'M-Pesa reports the payment failed.'],
            PaymentOutcome::Pending => ['type' => 'info', 'message' => 'M-Pesa has no final answer yet. Try again in a minute.'],
            null => ['type' => 'error', 'message' => 'This order has no M-Pesa prompt to check.'],
        };

        Inertia::flash('toast', $message);

        return back();
    }

    public function cancel(OwnerActionRequest $request, Order $order, CancelOrder $action): RedirectResponse
    {
        $done = $action->handle($order, $request->user());

        Inertia::flash('toast', $done
            ? ['type' => 'success', 'message' => "Order {$order->reference} cancelled."]
            : ['type' => 'error', 'message' => 'Only pending orders can be cancelled.']);

        return back();
    }

    public function resendReceipt(OwnerActionRequest $request, Order $order, ResendOrderReceipt $action): RedirectResponse
    {
        $done = $action->handle($order);

        Inertia::flash('toast', $done
            ? ['type' => 'success', 'message' => "Receipt sent to {$order->user->email}."]
            : ['type' => 'error', 'message' => 'Only paid orders have a receipt.']);

        return back();
    }

    /** @return list<array{value: string, label: string}> */
    private static function manualMethods(): array
    {
        return array_map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()], PaymentMethod::manual());
    }
}
