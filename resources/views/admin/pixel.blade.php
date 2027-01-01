@extends('layouts.app')
@section('title', 'ফেসবুক পিক্সেল')
@php($badge = fn (bool $on): string => 'inline-block rounded-full px-3 py-1 text-xs font-semibold '.($on ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'))
@section('content')
<div class="max-w-xl mx-auto space-y-6">
<div class="bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-2">ফেসবুক পিক্সেল</h1>
    <p class="mb-6 flex flex-wrap gap-2"><span class="{{ $badge($pixelId !== '') }}">ব্রাউজার ট্র্যাকিং {{ $pixelId !== '' ? 'চালু' : 'বন্ধ' }}</span><span class="{{ $badge($pixelId !== '' && $hasToken) }}">সার্ভার ট্র্যাকিং {{ $pixelId !== '' && $hasToken ? 'চালু' : 'বন্ধ' }}</span></p>
    <form method="POST" action="{{ route('admin.pixel.update') }}" class="space-y-4">@csrf
        <div><label for="meta_pixel_id" class="block text-sm mb-1">Pixel ID (Dataset ID)</label><input id="meta_pixel_id" name="meta_pixel_id" inputmode="numeric" autocomplete="off" value="{{ old('meta_pixel_id', $pixelId) }}" class="w-full border rounded-lg px-3 py-2 font-mono"><p class="text-xs text-slate-500 mt-1">খালি করে সেভ করলে সব ট্র্যাকিং বন্ধ হবে, টোকেনও মুছে যাবে।</p></div>
        <div><label for="meta_access_token" class="block text-sm mb-1">Conversions API Access Token</label>{{-- Not a password field: Chrome would fill in the admin's own password. --}}<input id="meta_access_token" name="meta_access_token" type="text" autocomplete="off" spellcheck="false" style="-webkit-text-security: disc" placeholder="{{ $hasToken ? 'সেভ করা আছে, বদলাতে চাইলে নতুনটা দিন' : '' }}" class="w-full border rounded-lg px-3 py-2"><p class="text-xs text-slate-500 mt-1">টোকেন ছাড়া সার্ভার ট্র্যাকিং ও Purchase ইভেন্ট যাবে না।</p></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    <div class="mt-6 text-sm text-slate-600 bg-slate-50 rounded-lg p-4">
        <b>কোথায় পাবেন:</b> <a href="https://business.facebook.com/events_manager2" target="_blank" rel="noopener" class="text-indigo-600">Meta Events Manager ↗</a> খুলে আপনার Pixel (Dataset) বাছুন, তারপর Settings-এ যান। Dataset ID সেখানেই থাকে, আর Conversions API অংশে Generate access token চাপলে টোকেন পাবেন।
    </div>
</div>
@if($pixelId !== '' && $hasToken)
<div class="bg-white rounded-xl shadow p-8">
    <h2 class="text-lg font-bold mb-4">সার্ভার ট্র্যাকিং টেস্ট</h2>
    <form method="POST" action="{{ route('admin.pixel.test') }}">@csrf
        <label for="test_event_code" class="block text-sm mb-1">Test event code (Events Manager → Test events)</label>
        <div class="flex gap-2"><input id="test_event_code" name="test_event_code" required maxlength="50" autocomplete="off" value="{{ old('test_event_code') }}" placeholder="TEST12345" class="flex-1 min-w-0 border rounded-lg px-3 py-2 font-mono"><button class="border rounded-lg px-4 py-2 font-semibold">টেস্ট পাঠান</button></div>
    </form>
    <h2 class="text-lg font-bold mt-8 mb-1">গত ৭ দিনের সার্ভার ইভেন্ট</h2>
    <p class="text-sm text-slate-500 mb-3">{{ $lastSent ? 'শেষবার পাঠানো হয়েছে: '.$lastSent->timezone('Asia/Dhaka')->format('d M Y, h:i A') : 'এখনো কিছু পাঠানো হয়নি।' }} প্রতি মিনিটে পাঠানো হয়।</p>
    @if($problem)<p class="mb-3 rounded-lg bg-rose-100 text-rose-800 px-4 py-3 text-sm break-words">Facebook-এর শেষ সমস্যা: {{ $problem }}</p>@endif
    @if($events->isNotEmpty())
    <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr><th class="p-2 text-left">ইভেন্ট</th><th class="p-2 text-right">গেছে</th><th class="p-2 text-right">অপেক্ষায়</th><th class="p-2 text-right">ব্যর্থ</th></tr></thead>
        <tbody>@foreach($events as $event)<tr class="border-t"><td class="p-2">{{ $event->name }}</td><td class="p-2 text-right">{{ $event->sent }}</td><td class="p-2 text-right">{{ $event->pending }}</td><td class="p-2 text-right">{{ $event->failed }}</td></tr>@endforeach</tbody>
    </table>
    @endif
</div>
@endif
</div>
@endsection
