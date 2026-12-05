<?php

namespace App\Actions\Shop;

use App\Actions\Clients\FindOrCreateClient;
use App\DTOs\Shop\ManualOrderData;
use App\Enums\OrderStatus;
use App\Events\ManualOrderCreated;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateManualOrder
{
    public function __construct(
        private FindOrCreateClient $findOrCreateClient,
        private MarkOrderPaid $markPaid,
        private StartOrderPayment $startPayment,
    ) {}

    /**
     * The owner sells books to someone directly, at catalogue price. Either the
     * payment was already received offline (the order is Paid straight away) or
     * an M-Pesa prompt is sent to the client's phone (Pending, like checkout).
     *
     * @throws ValidationException when a book is already owned or the prompt cannot be sent
     */
    public function handle(ManualOrderData $data, User $owner): Order
    {
        [$order, $accountCreated] = DB::transaction(function () use ($data, $owner) {
            $client = $this->findOrCreateClient->handle($data->name, $data->email);

            if ($client->user->isOwner()) {
                throw ValidationException::withMessages(['email' => 'Orders are for clients, not the owner account.']);
            }

            $books = Book::published()->whereKey($data->bookIds)->orderBy('title')->get();

            if ($books->count() !== count($data->bookIds)) {
                throw ValidationException::withMessages(['book_ids' => 'One of the books is no longer available.']);
            }

            $owned = Book::ownedBy($client->user)->whereKey($data->bookIds)->pluck('title');

            if ($owned->isNotEmpty()) {
                throw ValidationException::withMessages(['book_ids' => 'This client already owns: '.$owned->join(', ').'.']);
            }

            $order = Order::create([
                'reference' => Order::newReference(),
                'user_id' => $client->user->id,
                'total_kes' => (int) $books->sum('price_kes'),
                'payment_method' => $data->method,
                'phone' => $data->phone,
                'status' => OrderStatus::Pending,
                'recorded_by' => $owner->id,
                'notes' => $data->notes,
            ]);

            $books->each(fn (Book $b) => $order->items()->create([
                'book_id' => $b->id,
                'title' => $b->title,
                'price_kes' => $b->price_kes,
            ]));

            return [$order, $client->created];
        });

        ManualOrderCreated::dispatch($order, $accountCreated);

        if ($data->alreadyPaid) {
            $this->markPaid->handle($order, reference: $data->reference);

            return $order->refresh();
        }

        return $this->startPayment->handle($order);
    }
}
