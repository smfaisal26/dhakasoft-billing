@extends('layouts.app')
@section('title', 'SMS সেটিংস')
@section('content')
@php($get = fn ($k) => old($k, \App\Models\Setting::get($k)))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8"><h1 class="text-2xl font-bold mb-6">SMS সেটিংস</h1>
<form method="POST" class="space-y-5">@csrf
    <label class="flex items-start gap-2 bg-slate-50 rounded-lg p-4"><input type="checkbox" name="sms_enabled" value="1" class="mt-1" @checked($get('sms_enabled') === '1')><span><b>ক্লায়েন্ট ও রিসেলারদের জন্য চালু</b><span class="block text-xs text-slate-500">বন্ধ থাকলে BULK SMS মেনু শুধু অ্যাডমিন দেখবে, API-ও বন্ধ থাকবে।</span></span></label>
    <div><label for="rate" class="block text-sm mb-1">ব্র্যান্ড নামে (masking) প্রতি SMS-এ কত ক্রেডিট</label><input id="rate" type="number" min="1" max="20" name="sms_masking_rate" value="{{ $get('sms_masking_rate') }}" class="w-full border rounded-lg px-3 py-2"><p class="text-xs text-slate-500 mt-1">সাধারণ নম্বর থেকে সবসময় ১ ক্রেডিট।</p></div>
    <div class="grid grid-cols-2 gap-3"><div><label for="ps" class="block text-sm mb-1">প্রচারের SMS শুরু (ঘণ্টা)</label><input id="ps" type="number" min="0" max="23" name="sms_promo_start" value="{{ $get('sms_promo_start') }}" class="w-full border rounded-lg px-3 py-2"></div><div><label for="pe" class="block text-sm mb-1">শেষ (ঘণ্টা)</label><input id="pe" type="number" min="1" max="24" name="sms_promo_end" value="{{ $get('sms_promo_end') }}" class="w-full border rounded-lg px-3 py-2"></div></div>
    <div><label for="words" class="block text-sm mb-1">নিষিদ্ধ শব্দ (কমা দিয়ে বা প্রতি লাইনে)</label><textarea id="words" name="sms_blocked_words" rows="4" class="w-full border rounded-lg px-3 py-2">{{ $get('sms_blocked_words') }}</textarea><p class="text-xs text-slate-500 mt-1">এই শব্দ থাকলে SMS পাঠানো যাবে না।</p></div>
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
</form></div>
@endsection
