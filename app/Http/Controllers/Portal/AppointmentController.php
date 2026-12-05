<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Booking\CancelAppointment;
use App\DTOs\Booking\AppointmentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAppointmentRequest;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function cancel(CancelAppointmentRequest $request, Appointment $appointment, CancelAppointment $action): RedirectResponse
    {
        $action->handle($appointment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Appointment cancelled.']);

        return back();
    }

    public function index(Request $request): Response
    {
        return Inertia::render('portal/appointments', [
            'appointments' => AppointmentData::collect($request->user()->appointments()->orderByDesc('starts_at')->get()),
        ]);
    }
}
