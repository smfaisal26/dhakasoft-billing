<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Signs in API calls by the client's SMS API key, sent as a Bearer token, an X-Api-Key header or an
 * api_key field in the body. Keys in the address end up in server logs, so only the one-link API ("link")
 * takes them, as an apikey parameter.
 */
class SmsApiKey
{
    public function handle(Request $request, Closure $next, string $mode = '')
    {
        $body = $request->isJson() ? $request->json('api_key') : $request->request->get('api_key');
        $key = $request->bearerToken() ?: $request->header('X-Api-Key') ?: $body;
        if ($mode === 'link') {
            $key = $request->input('apikey') ?: $key;
        }
        $user = is_string($key) && $key !== '' ? User::where('sms_api_key_hash', hash('sha256', $key))->first() : null;
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Invalid API key.'], 401);
        }
        if (! $user->canUseSms() || ! $user->hasSmsMenu()) {
            return response()->json(['success' => false, 'message' => 'SMS is not active on this account.'], 403);
        }
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
