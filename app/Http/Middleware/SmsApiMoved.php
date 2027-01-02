<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Once bulk SMS has its own site, the old API links here keep working for clients' programs: their calls are
 * passed on, because many programs do not follow a redirect.
 */
class SmsApiMoved
{
    public function handle(Request $request, Closure $next)
    {
        $site = rtrim((string) config('app.sms_url'), '/');

        return $site === '' ? $next($request) : $this->passOn($request, $site);
    }

    private function passOn(Request $request, string $site): Response
    {
        $headers = array_filter([
            'Authorization' => $request->header('Authorization'),
            'X-Api-Key' => $request->header('X-Api-Key'),
            'Accept' => $request->header('Accept'),
        ]);
        $call = Http::withHeaders($headers)->withoutRedirecting()->connectTimeout(10)->timeout(60);
        $options = [];
        // Some programs send the key in the body of a GET call, so the body goes along whatever the method is.
        if ($request->getContent() !== '' || $request->request->count() > 0) {
            // PHP does not keep the raw body of a multipart form, only its fields.
            if (str_starts_with((string) $request->header('Content-Type'), 'multipart/form-data')) {
                $options['form_params'] = $request->request->all();
            } else {
                $call->withBody($request->getContent(), $request->header('Content-Type') ?: 'application/x-www-form-urlencoded');
            }
        }
        try {
            // Never tried twice: the first call may have sent a paid SMS.
            $answer = $call->send($request->method(), $site.$request->getRequestUri(), $options);
        } catch (ConnectionException $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'The SMS service did not answer. Check the report before sending again.'], 502);
        }

        return response($answer->body(), $answer->status())->header('Content-Type', $answer->header('Content-Type') ?: 'application/json');
    }
}
