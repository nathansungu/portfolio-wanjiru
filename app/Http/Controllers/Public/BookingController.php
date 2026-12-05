<?php

namespace App\Http\Controllers\Public;

use App\Actions\Booking\BookAppointment;
use App\DTOs\Booking\AppointmentData;
use App\DTOs\SeoData;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\Appointment;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function show(Request $request, AvailabilityService $availability): Response
    {
        $selected = $this->parseDate($request->query('date'));

        return Inertia::render('public/book', [
            'seo' => (new SeoData('Book a consultation', 'Pick a time for a consultation with Wanjiru Kamau, CPA(K): audit, tax and financial advisory in Nairobi or online.'))->toArray(),
            'types' => collect(AppointmentType::cases())->map(fn (AppointmentType $t) => [
                'value' => $t->value,
                'label' => $t->label(),
                'duration' => $t->durationMinutes(),
            ])->all(),
            'modes' => collect(MeetingMode::cases())->map(fn (MeetingMode $m) => [
                'value' => $m->value,
                'label' => $m->label(),
            ])->all(),
            'venue' => config('booking.venue'),
            'days' => $availability->days(),
            'selectedDate' => $selected?->format('Y-m-d'),
            'slots' => $selected ? $availability->slotsFor($selected) : [],
        ]);
    }

    public function store(StoreBookingRequest $request, BookAppointment $action): RedirectResponse
    {
        $result = $action->handle($request->toData(), $request->user());

        return redirect(URL::signedRoute('book.confirmation', ['appointment' => $result->appointment->id]))
            ->with('account_created', $result->accountCreated);
    }

    public function confirmation(Appointment $appointment): Response
    {
        return Inertia::render('public/booking-confirmed', [
            'seo' => (new SeoData('You are booked', 'Your consultation is confirmed.', index: false))->toArray(),
            'appointment' => AppointmentData::fromModel($appointment),
            'accountCreated' => (bool) session('account_created', false),
        ]);
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
