<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * On the separate bulk SMS site, closes the pages for hosting, domains and the company website.
 */
class SmsSite
{
    private const CLOSED = [
        'services.show', 'blog*', 'free*', 'offer*', 'domains.search',
        'client.domains*', 'client.services*', 'client.offer.store',
        'admin.services*', 'admin.domains*', 'admin.tlds*', 'admin.coupons*', 'admin.offer*', 'admin.pixel*', 'admin.free*', 'admin.posts*', 'admin.servers*',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! config('app.sms_only')) {
            return $next($request);
        }
        if ($request->routeIs('packages') && $request->route('section') === 'bulk-sms') {
            return redirect()->route('home');
        }
        if ($request->routeIs('client.sms.index', 'admin.sms.index')) {
            return redirect()->route($request->routeIs('admin.*') ? 'admin.dashboard' : 'client.dashboard');
        }
        if ($request->routeIs('admin.sms.customers', 'admin.sms.customers.show') && $request->isMethodSafe()) {
            // Both lists of accounts are one here.
            return $request->routeIs('admin.sms.customers')
                ? redirect()->route('admin.clients', $request->query())
                : redirect()->route('admin.clients.show', $request->route()->originalParameter('user'));
        }
        abort_if($request->routeIs('packages', ...self::CLOSED), 404);

        return $next($request);
    }
}
