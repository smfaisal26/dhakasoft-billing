<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\ClientLoginController;
use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() && ! $request->user()?->isAdmin() && $request->session()->has(ClientLoginController::SESSION_KEY)) {
            return redirect()->route('client.dashboard')->with('err', 'আপনি এখন ক্লায়েন্ট প্যানেলে আছেন। অ্যাডমিন পেজ খুলতে আগে "অ্যাডমিনে ফিরুন" চাপুন।');
        }
        abort_unless($request->user()?->isAdmin(), 403);

        return $next($request);
    }
}
