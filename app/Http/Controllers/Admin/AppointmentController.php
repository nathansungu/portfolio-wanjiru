<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\CancelAppointment;
use App\DTOs\Booking\AppointmentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAppointmentRequest;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/appointments/index', [
            'upcoming' => AppointmentData::collect(
                Appointment::upcoming()->orderBy('starts_at')->get(),
            ),
            'past' => AppointmentData::collect(
                Appointment::query()
                    ->where(fn ($q) => $q->where('starts_at', '<', now())->orWhere('status', '!=', 'confirmed'))
                    ->orderByDesc('starts_at')
                    ->limit(50)
                    ->get(),
            ),
        ]);
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment, CancelAppointment $action): RedirectResponse
    {
        $action->handle($appointment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Appointment cancelled.']);

        return back();
    }
}
