<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaEvent;
use App\Models\Setting;
use App\Services\Meta\ConversionsApi;
use App\Services\Meta\MetaTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class MetaPixelController extends Controller
{
    public function form(): View
    {
        return view('admin.pixel', [
            'pixelId' => MetaTracking::pixelId(),
            'hasToken' => MetaTracking::accessToken() !== null,
            'events' => MetaEvent::selectRaw("name, sum(status = 'sent') as sent, sum(status = 'pending') as pending, sum(status = 'failed') as failed")
                ->groupBy('name')->orderBy('name')->get(),
            'lastSent' => MetaEvent::where('status', 'sent')->latest('sent_at')->first()?->sent_at,
            'problem' => MetaEvent::whereIn('status', ['pending', 'failed'])->whereNotNull('error')->latest('id')->value('error'),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meta_pixel_id' => ['nullable', 'regex:/^\d{10,20}$/'],
            'meta_access_token' => ['nullable', 'string', 'max:1000', 'regex:/^[A-Za-z0-9_-]{50,}$/'],
        ], [
            'meta_pixel_id.regex' => 'Pixel ID-তে শুধু সংখ্যা থাকবে (সাধারণত ১৫-১৬টা)।',
            'meta_access_token.regex' => 'Access Token ঠিকভাবে কপি হয়নি। পুরোটা আবার কপি করে দিন।',
        ]);
        $pixelId = $data['meta_pixel_id'] ?? '';
        $token = $data['meta_access_token'] ?? '';
        $values = ['meta_pixel_id' => $pixelId];
        if ($pixelId === '') {
            $values['meta_access_token'] = '';
        } elseif ($token !== '') {
            $values['meta_access_token'] = Crypt::encryptString($token);
        }
        Setting::put($values);

        return back()->with('ok', $pixelId === '' ? 'Pixel বন্ধ করা হয়েছে।' : 'সেভ হয়েছে। Pixel ওয়েবসাইটে চালু আছে।');
    }

    public function test(Request $request, ConversionsApi $api): RedirectResponse
    {
        $code = $request->validate(['test_event_code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/']])['test_event_code'];
        if (! MetaTracking::serverEnabled()) {
            return back()->with('err', 'আগে Pixel ID আর Access Token সেভ করুন।');
        }
        $error = $api->test($code, (string) $request->ip(), (string) $request->userAgent());

        return $error
            ? back()->withInput()->with('err', 'Facebook নেয়নি: '.$error)
            : back()->withInput()->with('ok', 'Facebook টেস্ট ইভেন্ট পেয়েছে। Events Manager-এর Test events ট্যাবে PageView দেখুন।');
    }
}
