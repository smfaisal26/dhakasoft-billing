@extends('layouts.app')
@section('title', 'SMS গেটওয়ে')
@section('content')
@php($c = $gateway->config ?? [])
@php($in = 'w-full border rounded-lg px-3 py-2')
@php($senders = old('senders', $gateway->senderIds()))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-6 sm:p-8"><h1 class="text-2xl font-bold mb-6">{{ $gateway->exists ? $gateway->name : 'SMS API বসান' }}</h1>
<form method="POST" action="{{ $gateway->exists ? route('admin.sms.gateways.update', $gateway) : route('admin.sms.gateways.store') }}" class="space-y-5">@csrf
    <div><label for="api_key" class="block text-sm mb-1">API key</label><input id="api_key" type="password" name="api_key" autocomplete="off" placeholder="{{ empty($c['api_key']) ? '' : 'সেভ করা আছে, বদলাতে চাইলে নতুনটা দিন' }}" class="{{ $in }}"></div>
    <div><label for="senders" class="block text-sm mb-1">Sender ID (প্রতি লাইনে একটা)</label><textarea id="senders" name="senders" rows="4" placeholder="8809640XXXXXX" class="{{ $in }}">{{ is_array($senders) ? implode("\n", $senders) : $senders }}</textarea><p class="text-xs text-slate-500 mt-1">প্রথমটা দিয়ে সাধারণভাবে SMS যাবে। বাকি নম্বরগুলো ক্লায়েন্টরা পাঠানোর সময় বেছে নিতে পারবে। ব্র্যান্ড নাম শুধু আপনি বেছে নিতে পারবেন।</p></div>
    <div><label for="url" class="block text-sm mb-1">API ঠিকানা (URL), না দিলেও চলবে</label><input id="url" name="url" value="{{ old('url', $c['url'] ?? '') }}" placeholder="{{ \App\Services\Sms\Gateways\SmsApiV3Gateway::DEFAULT_URL }}" class="{{ $in }}"><p class="text-xs text-slate-500 mt-1">খালি রাখলে FastSMSBD দিয়ে যাবে।</p></div>
    @if($gateway->exists)
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $gateway->is_default))> এটা দিয়ে SMS যাবে</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $gateway->active))> চালু</label>
    @endif
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
</form></div>
@endsection
