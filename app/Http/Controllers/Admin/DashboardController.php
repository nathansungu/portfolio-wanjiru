<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\ServiceRequest;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                ['label' => 'New requests', 'value' => ServiceRequest::where('status', RequestStatus::Submitted)->count()],
                ['label' => 'Upcoming appointments', 'value' => Appointment::upcoming()->count()],
                ['label' => 'Book sales', 'value' => 'KES '.number_format((int) Order::where('status', OrderStatus::Paid)->sum('total_kes'))],
            ],
        ]);
    }
}
