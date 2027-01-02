<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Sms\NoticeSms;
use App\Services\Sms\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lets the billing site send the company's own SMS through the gateway of the SMS site.
 */
class NoticeController extends Controller
{
    public function __invoke(Request $request, NoticeSms $sms): JsonResponse
    {
        $key = (string) config('app.sms_notice_key');
        abort_unless(config('app.sms_only') && $key !== '', 404);
        abort_unless(hash_equals($key, (string) $request->bearerToken()), 401);
        $data = $request->validate(['to' => 'required|string|max:20', 'message' => 'required|string|max:1000']);
        $phone = PhoneNumber::normalize($data['to']);
        abort_unless($phone !== null, 422);

        return response()->json(['success' => $sms->send($phone, $data['message'])]);
    }
}
