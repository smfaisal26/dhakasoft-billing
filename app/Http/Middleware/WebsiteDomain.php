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
    private const PAGES = ['home', 'packages', 'services.show', 'domains.search', 'blog', 'blog.show', 'free', 'free.show', 'free.download', 'offer', 'sitemap'];

    public function handle(Request $request, Closure $next)
    {
        $website = config('app.website_url');
        if (! $website) {
            return $next($request);
        }

        $onWebsite = Str::chopStart($request->getHost(), 'www.') === parse_url($website, PHP_URL_HOST);
        // Names are searched and ordered on the billing domain, where the client's session is.
        $searchesDomain = $request->routeIs('domains.search') && $request->query->has('q');
        if ($onWebsite && ($searchesDomain || ! $request->routeIs(...self::PAGES))) {
            return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri());
        }
        // One address per page, so that search engines do not see the website twice.
        if ($onWebsite && Str::startsWith($request->getHost(), 'www.')) {
            return redirect()->away(rtrim($website, '/').$request->getRequestUri(), 301);
        }
        // Signed-in clients order from the home page of the billing domain. Everyone else belongs on the website.
        if (! $onWebsite && $request->routeIs('home') && $request->user()?->isAdmin() !== false) {
            return redirect()->away($website);
        }

        return $next($request);
    }
}
