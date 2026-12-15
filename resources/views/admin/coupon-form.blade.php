@extends('layouts.app')
@section('title', 'কুপন')
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $coupon->exists ? 'কুপন এডিট' : 'নতুন কুপন' }}</h1>
    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">কোড</label><input name="code" value="{{ old('code', $coupon->code) }}" required placeholder="EID20" class="w-full border rounded-lg px-3 py-2 uppercase font-mono"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm mb-1">ছাড়ের ধরন</label><select name="type" class="w-full border rounded-lg px-3 py-2"><option value="percent" @selected(old('type', $coupon->type) === 'percent')>শতাংশ (%)</option><option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>নির্দিষ্ট টাকা</option></select></div>
            <div><label class="block text-sm mb-1">পরিমাণ</label><input name="value" type="number" step="0.01" value="{{ old('value', $coupon->value) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div><label class="block text-sm mb-1">কিসে চলবে</label><select name="applies_to" class="w-full border rounded-lg px-3 py-2">@foreach(['all' => 'হোস্টিং ও ডোমেইন দুটোতেই', 'hosting' => 'শুধু হোস্টিং', 'domain' => 'শুধু ডোমেইন'] as $k => $l)<option value="{{ $k }}" @selected(old('applies_to', $coupon->applies_to) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm mb-1">সর্বোচ্চ কতবার (খালি = সীমাহীন)</label><input name="max_uses" type="number" min="1" value="{{ old('max_uses', $coupon->max_uses) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">মেয়াদ শেষ (খালি = নেই)</label><input name="expires_at" type="date" value="{{ old('expires_at', $coupon->expires_at?->toDateString()) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="recurring" value="1" @checked(old('recurring', $coupon->recurring))> রিনিউ ইনভয়েসেও ছাড় পাবে (প্রতিবার)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $coupon->active))> চালু (Active)</label>
        @if($coupon->exists)<p class="text-xs text-slate-500">এ পর্যন্ত ব্যবহার হয়েছে {{ $coupon->uses }} বার।</p>@endif
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    @if($coupon->exists)
        <form method="POST" action="{{ route('admin.coupons.delete', $coupon) }}" class="mt-4" onsubmit="return confirm('কুপনটা মুছে ফেলবেন?')">@csrf<button class="text-rose-600 text-sm">কুপন মুছুন</button></form>
    @endif
</div>
@endsection
