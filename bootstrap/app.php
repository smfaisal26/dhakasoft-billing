<?php

use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\SmsMoved;
use App\Http\Middleware\SmsSite;
use App\Http\Middleware\TrackVisit;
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
        // SSLCommerz posts back cross-site without our CSRF token; requests are verified via its validation API.
        $middleware->validateCsrfTokens(except: ['pay/sslcommerz/*']);
        $middleware->web(append: [WebsiteDomain::class, SmsSite::class, SmsMoved::class, ActiveAccount::class, TrackVisit::class]);
        // The Facebook Pixel writes and reads these in the browser.
        $middleware->encryptCookies(except: ['_fbp', '_fbc']);
        // Before "auth", so that a visitor logs in on the billing domain and not on the website's.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: WebsiteDomain::class);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SmsSite::class);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SmsMoved::class);
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? '/admin' : '/client');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'smsapiv3') || $request->expectsJson(),
        );
    })->create();
