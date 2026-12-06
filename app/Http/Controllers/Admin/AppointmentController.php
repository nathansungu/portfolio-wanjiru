<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\BookForClient;
use App\Actions\Booking\CancelAppointment;
use App\DTOs\Booking\AppointmentData;
use App\DTOs\Booking\AvailabilityRuleData;
use App\DTOs\Shop\ClientOptionData;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAppointmentForClientRequest;
use App\Http\Requests\CancelAppointmentRequest;
use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function create(Request $request, AvailabilityService $availability): Response
    {
        return Inertia::render('admin/appointments/create', [
            'clients' => ClientOptionData::allClients(),
            // ?client=ID preselects a client (from the Clients page).
            'selectedClientId' => $request->integer('client') ?: null,
            'types' => AppointmentType::options(),
            'modes' => MeetingMode::options(),
            'venue' => config('booking.venue'),
            'today' => today()->format('Y-m-d'),
            'maxDate' => today()->addYear()->format('Y-m-d'),
            'booked' => $availability->upcomingBookedStarts(),
            'blockedDates' => $availability->upcomingBlockedDates(),
            'rules' => AvailabilityRule::orderBy('day_of_week')->get()
                ->map(fn (AvailabilityRule $r) => AvailabilityRuleData::fromModel($r))->all(),
            'lunchHour' => (int) config('booking.lunch_hour'),
        ]);
    }

    public function store(StoreAppointmentForClientRequest $request, BookForClient $action): RedirectResponse
    {
        $result = $action->handle($request->toData(), $request->client(), $request->user());
        $a = $result->appointment;

        Inertia::flash('toast', ['type' => 'success', 'message' => "Booked {$a->name} for {$a->starts_at->format('D j M, H:i')}. They have been emailed."]);

        return redirect()->route('admin.appointments.index');
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment, CancelAppointment $action): RedirectResponse
    {
        $action->handle($appointment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Appointment cancelled.']);

        return back();
    }
}
