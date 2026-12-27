<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Keeps the company website on its own domain and the panels on the billing domain, when both point to this app.
 */
class WebsiteDomain
{
    private const PAGES = ['home', 'packages', 'services.show'];

    public function handle(Request $request, Closure $next)
    {
        $website = config('app.website_url');
        if (! $website) {
            return $next($request);
        }

        $onWebsite = Str::chopStart($request->getHost(), 'www.') === parse_url($website, PHP_URL_HOST);
        if ($onWebsite && ! $request->routeIs(...self::PAGES)) {
            return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri());
        }
        // Signed-in clients order from the home page of the billing domain. Everyone else belongs on the website.
        if (! $onWebsite && $request->routeIs('home') && $request->user()?->isAdmin() !== false) {
            return redirect()->away($website);
        }

        return $next($request);
    }
}
