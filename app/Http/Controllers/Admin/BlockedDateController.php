<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\BlockDate;
use App\Actions\Booking\UnblockDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlockedDateRequest;
use App\Models\BlockedDate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BlockedDateController extends Controller
{
    public function store(StoreBlockedDateRequest $request, BlockDate $action): RedirectResponse
    {
        $action->handle($request->toDate());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Date blocked.']);

        return back();
    }

    public function destroy(BlockedDate $blockedDate, UnblockDate $action): RedirectResponse
    {
        $action->handle($blockedDate);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Date unblocked.']);

        return back();
    }
}
