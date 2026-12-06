<?php

namespace App\Http\Controllers\Portal;

use App\DTOs\Booking\AppointmentData;
use App\DTOs\Services\ServiceRequestData;
use App\DTOs\Shop\BookData;
use App\DTOs\Shop\OrderData;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\ServicePricing;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('portal/dashboard', [
            'appointments' => AppointmentData::collect(
                $user->appointments()->orderByDesc('starts_at')->get(),
            ),
            'orders' => OrderData::collect($user->orders()->with(['items', 'user'])->latest()->limit(5)->get()),
            'library' => BookData::collect(Book::withTrashed()->ownedBy($user)->orderBy('title')->get()),
            'requests' => ServiceRequestData::collect(
                $user->serviceRequests()->with('user')->latest()->get(),
                withPrice: app(ServicePricing::class)->isPublic(),
            ),
        ]);
    }
}
