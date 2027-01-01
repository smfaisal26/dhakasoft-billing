<?php

namespace App\Http\Middleware;

use App\Services\Meta\MetaTracking;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Counts a visit to the website and the order pages for the Facebook Pixel. The client and admin panels are left out.
 */
class TrackVisit
{
    private const PAGES = ['home', 'packages', 'services.show', 'domains.search', 'blog', 'blog.show', 'free', 'free.show', 'offer', 'offer.order', 'login', 'register', 'client.order'];

    public function __construct(private MetaTracking $meta) {}

    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethod('GET') || ! $request->routeIs(...self::PAGES) || ! $this->meta->tracks($request)) {
            return $next($request);
        }

        $this->meta->rememberClick($request);
        $this->meta->onPage('PageView');
        $response = $next($request);
        // A page fetched in advance may never be opened. If it is, the browser still reports it.
        if ($response->getStatusCode() === 200 && ! Str::contains((string) $request->headers->get('Sec-Purpose'), 'prefetch')) {
            $this->meta->pageShown($request);
        }

        return $response;
    }
}
