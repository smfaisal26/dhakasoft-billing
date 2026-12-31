<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SmsCampaign;
use App\Models\SmsMessage;
use App\Services\Sms\CampaignBuilder;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsDispatcher;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SmsController extends Controller
{
    public function send(Request $request, CampaignBuilder $builder, SmsDispatcher $dispatcher): JsonResponse
    {
        if (is_array($request->input('to'))) {
            $request->merge(['to' => implode(',', array_filter($request->input('to'), 'is_scalar'))]);
        }
        $data = $request->validate([
            'to' => 'required|string',
            'message' => 'required|string|max:2000',
            'sender_id' => 'nullable|string|max:20',
            'type' => 'nullable|in:transactional,promotional',
            'schedule' => 'nullable|date|after:now',
        ]);

        return $this->deliver($request, $data, $builder, $dispatcher);
    }

    /** The one-link API: every value is a parameter of the address (GET) or of the body (POST). */
    public function link(Request $request, CampaignBuilder $builder, SmsDispatcher $dispatcher): JsonResponse
    {
        // Laravel answers HEAD on GET routes, and a link checker must not send a paid SMS.
        abort_if($request->isMethod('HEAD'), 405);
        $data = $request->validate([
            'msisdn' => 'required|string',
            'smstext' => 'required|string|max:2000',
            'sender' => 'nullable|string|max:20',
        ]);

        return $this->deliver($request, ['to' => $data['msisdn'], 'message' => $data['smstext'], 'sender_id' => $data['sender'] ?? null], $builder, $dispatcher);
    }

    /** @param  array{to: string, message: string, sender_id?: ?string, type?: ?string, schedule?: ?string}  $data */
    private function deliver(Request $request, array $data, CampaignBuilder $builder, SmsDispatcher $dispatcher): JsonResponse
    {
        $list = PhoneNumber::parseList($data['to']);
        try {
            $campaign = $builder->create($request->user(), [
                'name' => 'API '.now()->format('d M H:i'),
                'message' => $data['message'],
                'type' => $data['type'] ?? 'transactional',
                'sender' => $data['sender_id'] ?? null,
                'scheduled_at' => isset($data['schedule']) ? Carbon::parse($data['schedule'])->setTimezone(config('app.timezone')) : null,
                'source' => 'api',
            ], $list['contacts']);
        } catch (SmsException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        $dispatcher->sendNowIfSmall($campaign);

        return response()->json([
            'success' => true,
            'id' => $campaign->id,
            'recipients' => $campaign->total,
            'invalid' => $list['invalid'],
            'cost' => SmsMoney::toTaka($campaign->cost),
            'balance' => SmsMoney::toTaka($request->user()->fresh()->sms_balance),
        ]);
    }

    public function balance(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'balance' => SmsMoney::toTaka($request->user()->sms_balance)]);
    }

    public function report(Request $request, int $campaign): JsonResponse
    {
        $campaign = SmsCampaign::where('user_id', $request->user()->id)->findOrFail($campaign);

        return response()->json([
            'success' => true,
            'id' => $campaign->id,
            'status' => $campaign->status,
            'messages' => $campaign->messages()->orderBy('id')->paginate(500, ['phone', 'status', 'cost', 'error'])
                ->through(fn (SmsMessage $m) => ['phone' => $m->phone, 'status' => $m->status, 'cost' => SmsMoney::toTaka($m->cost), 'error' => $m->error])->items(),
        ]);
    }
}
