<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Closure;
use Illuminate\Http\Request;

/**
 * Once bulk SMS has its own site, the SMS pages here lead there.
 */
class SmsMoved
{
    public function handle(Request $request, Closure $next)
    {
        $site = rtrim((string) config('app.sms_url'), '/');
        if ($site === '') {
            return $next($request);
        }
        if ($this->sellsSms($request)) {
            return redirect()->away($site);
        }
        if ($request->routeIs('client.sms.*', 'admin.sms.*')) {
            // Numbers in an address may belong to something else there, so those pages open the overview instead.
            $samePage = $request->isMethodSafe() && ! $request->route()->parameters();

            return redirect()->away($site.($samePage ? $request->getRequestUri() : ($request->routeIs('admin.*') ? '/admin/sms' : '/client/sms')));
        }

        return $next($request);
    }

    private function sellsSms(Request $request): bool
    {
        if ($request->routeIs('packages')) {
            return $request->route('section') === 'bulk-sms';
        }
        if (! $request->routeIs('client.order', 'client.order.store')) {
            return false;
        }
        $product = $request->route('product');

        return ($product instanceof Product ? $product : Product::find($product))?->type === Product::SMS;
    }
}
