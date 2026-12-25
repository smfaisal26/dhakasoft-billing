@extends('layouts.app')
@section('title', 'SMS রেট ও সেটিংস')
@section('content')
@php($get = fn ($k) => old($k, \App\Models\Setting::get($k)))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8"><h1 class="text-2xl font-bold mb-6">SMS রেট ও সেটিংস</h1>
<form method="POST" class="space-y-5">@csrf
    <label class="flex items-start gap-2 bg-slate-50 rounded-lg p-4"><input type="checkbox" name="sms_enabled" value="1" class="mt-1" @checked($get('sms_enabled') === '1')><span><b>সব ক্লায়েন্ট ও রিসেলার BULK SMS মেনু পাবে</b><span class="block text-xs text-slate-500">কোনো ক্লায়েন্টের জন্য আলাদা করে মেনু দিতে বা বন্ধ করতে তার কাস্টমার পেজে যান।</span></span></label>
    <fieldset class="border rounded-lg p-4"><legend class="font-semibold px-1">প্রতি SMS-এর রেট (টাকা)</legend>
        <div class="grid grid-cols-2 gap-3">@foreach(['sms_rate_client' => 'ক্লায়েন্ট', 'sms_rate_client_masking' => 'ক্লায়েন্ট, ব্র্যান্ড নামে', 'sms_rate_reseller' => 'রিসেলার', 'sms_rate_reseller_masking' => 'রিসেলার, ব্র্যান্ড নামে'] as $k => $l)<div><label for="{{ $k }}" class="block text-sm mb-1">{{ $l }}</label><input id="{{ $k }}" type="number" step="0.0001" min="0" name="{{ $k }}" value="{{ $get($k) }}" placeholder="0.00" class="w-full border rounded-lg px-3 py-2"></div>@endforeach</div>
        <p class="text-xs text-slate-500 mt-2">রেট খালি থাকলে ওই ধরনের SMS পাঠানো যাবে না। কারও জন্য আলাদা রেট দিতে চাইলে তার কাস্টমার পেজে বসান।</p></fieldset>
    <div><label for="min" class="block text-sm mb-1">ক্লায়েন্ট একবারে সর্বনিম্ন কত টাকা যোগ করবে</label><input id="min" type="number" min="1" name="sms_min_topup" value="{{ $get('sms_min_topup') }}" class="w-full border rounded-lg px-3 py-2"></div>
    <div class="grid grid-cols-2 gap-3"><div><label for="ps" class="block text-sm mb-1">প্রচারের SMS শুরু (ঘণ্টা)</label><input id="ps" type="number" min="0" max="23" name="sms_promo_start" value="{{ $get('sms_promo_start') }}" class="w-full border rounded-lg px-3 py-2"></div><div><label for="pe" class="block text-sm mb-1">শেষ (ঘণ্টা)</label><input id="pe" type="number" min="1" max="24" name="sms_promo_end" value="{{ $get('sms_promo_end') }}" class="w-full border rounded-lg px-3 py-2"></div></div>
    <div><label for="words" class="block text-sm mb-1">নিষিদ্ধ শব্দ (কমা দিয়ে বা প্রতি লাইনে)</label><textarea id="words" name="sms_blocked_words" rows="4" class="w-full border rounded-lg px-3 py-2">{{ $get('sms_blocked_words') }}</textarea><p class="text-xs text-slate-500 mt-1">এই শব্দ থাকলে SMS পাঠানো যাবে না।</p></div>
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
</form></div>
@endsection
