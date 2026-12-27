<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\ClientLoginController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs out an account the admin has deactivated, also when it was already signed in or is remembered.
 * An admin may still look around in the panel of a deactivated client.
 */
class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->status === 'inactive' && ! $request->session()->has(ClientLoginController::SESSION_KEY)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('err', 'This account is not active. Please contact us.');
        }

        return $next($request);
    }
}
