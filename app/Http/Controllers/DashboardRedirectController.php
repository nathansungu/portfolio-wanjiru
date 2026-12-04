<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Fortify sends users to /dashboard after login; route them by role.
 */
class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user()->isOwner()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('portal.dashboard');
    }
}
