<?php

namespace App\Http\Middleware;

use App\Services\ClientMenu;
use Closure;
use Illuminate\Http\Request;

/**
 * Closes the pages of the menus the admin has hidden from the signed-in client.
 */
class ClientMenuAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        foreach ($user ? ClientMenu::ITEMS : [] as $key => $item) {
            if ($item['pages'] && $request->routeIs(...$item['pages']) && ! $user->hasMenu($key)) {
                abort_unless($request->isMethodSafe(), 403);
                $redirect = redirect()->route('client.dashboard');

                return $request->routeIs('home') ? $redirect : $redirect->with('err', 'এই মেনুটা আপনার অ্যাকাউন্টে চালু নেই। প্রয়োজন হলে আমাদের সাথে যোগাযোগ করুন।');
            }
        }

        return $next($request);
    }
}
