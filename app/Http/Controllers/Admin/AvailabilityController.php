<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\UpdateAvailability;
use App\DTOs\Booking\AvailabilityRuleData;
use App\DTOs\Booking\BlockedDateData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAvailabilityRequest;
use App\Models\AvailabilityRule;
use App\Models\BlockedDate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/availability/edit', [
            'rules' => AvailabilityRule::orderBy('day_of_week')->get()
                ->map(fn (AvailabilityRule $r) => AvailabilityRuleData::fromModel($r))->all(),
            'blocked' => BlockedDate::where('date', '>=', today())->orderBy('date')->get()
                ->map(fn (BlockedDate $b) => BlockedDateData::fromModel($b))->all(),
            'lunchHour' => (int) config('booking.lunch_hour'),
        ]);
    }

    public function update(UpdateAvailabilityRequest $request, UpdateAvailability $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Availability saved.']);

        return back();
    }
}
