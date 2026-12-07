<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\SetBookingWindow;
use App\Actions\Booking\UpdateAvailability;
use App\DTOs\Booking\AvailabilityRuleData;
use App\DTOs\Booking\BlockedDateData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetBookingWindowRequest;
use App\Http\Requests\Admin\UpdateAvailabilityRequest;
use App\Models\AvailabilityRule;
use App\Models\BlockedDate;
use App\Services\BookingWindow;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    public function edit(BookingWindow $window): Response
    {
        return Inertia::render('admin/availability/edit', [
            'rules' => AvailabilityRule::orderBy('day_of_week')->get()
                ->map(fn (AvailabilityRule $r) => AvailabilityRuleData::fromModel($r))->all(),
            'blocked' => BlockedDate::where('date', '>=', today())->orderBy('date')->get()
                ->map(fn (BlockedDate $b) => BlockedDateData::fromModel($b))->all(),
            'lunchHour' => (int) config('booking.lunch_hour'),
            'windowDays' => $window->days(),
            'windowOptions' => $window->options(),
        ]);
    }

    public function update(UpdateAvailabilityRequest $request, UpdateAvailability $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Availability saved.']);

        return back();
    }

    public function window(SetBookingWindowRequest $request, SetBookingWindow $action): RedirectResponse
    {
        $action->handle($request->days());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Clients can now book up to {$request->days()} days ahead."]);

        return back();
    }
}
