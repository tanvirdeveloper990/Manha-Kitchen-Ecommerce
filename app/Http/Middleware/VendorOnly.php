<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorOnly
{
    public function handle(Request $request, Closure $next)
    {
        $vendor = $request->user()?->vendor;
        if (! $vendor) {
            abort(403);
        }
        // An approval can be withdrawn while the vendor is signed in, so check on every request.
        if (! $vendor->isApproved()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->flash('error', 'Your vendor account is not active. Please contact the admin.');

            return \Inertia\Inertia::location('/vendor/login');
        }

        return $next($request);
    }
}
