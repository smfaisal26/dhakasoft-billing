<?php

use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\WebsiteDomain;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The website is behind Cloudflare: take the visitor's address from it, or the request limits count everyone as one.
        // The ranges are from https://www.cloudflare.com/ips-v4 (the server has no IPv6).
        $middleware->trustProxies(at: [
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
            '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
            '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        ], headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        // SSLCommerz posts back cross-site without our CSRF token; requests are verified via its validation API.
        $middleware->validateCsrfTokens(except: ['pay/sslcommerz/*']);
        $middleware->web(append: [WebsiteDomain::class, ActiveAccount::class]);
        // Before "auth", so that a visitor logs in on the billing domain and not on the website's.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: WebsiteDomain::class);
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? '/admin' : '/client');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
