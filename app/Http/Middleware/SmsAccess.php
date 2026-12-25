<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/**
 * Keeps the BULK SMS pages hidden from clients until the admin opens them for sale.
 */
class SmsAccess
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Setting::get('sms_enabled') === '1' || $request->user()?->isAdmin(), 404);

        return $next($request);
    }
}
