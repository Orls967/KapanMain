<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    /**
     * Redirect the authenticated user to the dashboard matching their role.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $route = match ($request->user()->role) {
            'admin' => 'admin.dashboard',
            'owner' => 'owner.dashboard',
            'customer' => 'customer.bookings.index',
            default => abort(403),
        };

        return redirect()->route($route);
    }
}
