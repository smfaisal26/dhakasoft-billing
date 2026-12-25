<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Keeps the BULK SMS pages hidden from clients the admin has not opened them to.
 */
class SmsAccess
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->hasSmsMenu(), 404);

        return $next($request);
    }
}
