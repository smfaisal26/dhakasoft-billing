@extends('layouts.app')
@section('title', 'SMS গেটওয়ে')
@section('content')
@php($c = $gateway->config ?? [])
@php($in = 'w-full border rounded-lg px-3 py-2')
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8"><h1 class="text-2xl font-bold mb-6">{{ $gateway->exists ? 'গেটওয়ে এডিট' : 'SMS API বসান' }}</h1>
<form method="POST" action="{{ $gateway->exists ? route('admin.sms.gateways.update', $gateway) : route('admin.sms.gateways.store') }}" class="space-y-4">@csrf
    <div><label for="driver" class="block text-sm mb-1">কোন কোম্পানির API</label><select id="driver" name="driver" class="{{ $in }}">@foreach(\App\Models\SmsGateway::DRIVERS as $k => $l)<option value="{{ $k }}" @selected(old('driver', $gateway->driver) === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label for="name" class="block text-sm mb-1">নাম (শুধু আপনি দেখবেন)</label><input id="name" name="name" value="{{ old('name', $gateway->name) }}" required maxlength="100" class="{{ $in }}"></div>
    <div data-for="bulksmsbd alpha custom"><label for="api_key" class="block text-sm mb-1">API key {{ empty($c['api_key']) ? '' : '(সেভ করা আছে, বদলাতে চাইলে দিন)' }}</label><input id="api_key" type="password" name="api_key" autocomplete="off" class="{{ $in }}"><p class="text-xs text-slate-500 mt-1">এনক্রিপ্ট করে রাখা হয়, পরে আর দেখানো হয় না।</p></div>
    <div data-for="bulksmsbd alpha custom"><label for="default_sender" class="block text-sm mb-1">ডিফল্ট Sender ID / নম্বর</label><input id="default_sender" name="default_sender" value="{{ old('default_sender', $gateway->default_sender) }}" maxlength="20" placeholder="8809617XXXXXX" class="{{ $in }}"></div>
    <div data-for="custom" class="space-y-4 border-t pt-4">
        <p class="text-sm bg-slate-50 rounded-lg p-3">আপনার SMS কোম্পানির API ডকুমেন্ট দেখে নিচের ঘরগুলো পূরণ করুন। যেখানে যা বসবে: <code>{api_key}</code> <code>{to}</code> (8801...) <code>{to_local}</code> (01...) <code>{message}</code> <code>{sender}</code></p>
        <div class="grid sm:grid-cols-4 gap-3"><div class="sm:col-span-3"><label for="url" class="block text-sm mb-1">API ঠিকানা (URL)</label><input id="url" name="url" value="{{ old('url', $c['url'] ?? '') }}" placeholder="https://example.com/api/send" class="{{ $in }}"></div><div><label for="method" class="block text-sm mb-1">পদ্ধতি</label><select id="method" name="method" class="{{ $in }}">@foreach(['POST' => 'POST', 'GET' => 'GET', 'JSON' => 'POST (JSON)'] as $k => $l)<option value="{{ $k }}" @selected(old('method', $c['method'] ?? 'POST') === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div><label for="params" class="block text-sm mb-1">প্যারামিটার (প্রতি লাইনে একটা)</label><textarea id="params" name="params" rows="5" class="{{ $in }} font-mono text-sm">{{ old('params', $c['params'] ?? "api_key={api_key}\nsenderid={sender}\nnumber={to}\nmessage={message}") }}</textarea></div>
        <div><label for="headers" class="block text-sm mb-1">হেডার (লাগলে, প্রতি লাইনে একটা)</label><textarea id="headers" name="headers" rows="2" placeholder="Authorization=Bearer {api_key}" class="{{ $in }} font-mono text-sm">{{ old('headers', $c['headers'] ?? '') }}</textarea></div>
        <div><label for="success_text" class="block text-sm mb-1">সফল হলে API-র উত্তরে যে লেখা থাকে</label><input id="success_text" name="success_text" value="{{ old('success_text', $c['success_text'] ?? '') }}" placeholder='"status":"success"' class="{{ $in }} font-mono text-sm"><p class="text-xs text-slate-500 mt-1">এই লেখা না পেলে SMS ব্যর্থ ধরে ক্রেডিট ফেরত দেওয়া হয়, তাই এমন লেখা দিন যা শুধু সফল হলেই আসে।</p></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $gateway->is_default))> ডিফল্ট গেটওয়ে (এটা দিয়ে SMS যাবে)</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $gateway->active))> চালু</label>
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
</form></div>
<script>
(() => {
    const driver = document.getElementById('driver');
    const show = () => document.querySelectorAll('[data-for]').forEach(el => el.classList.toggle('hidden', !el.dataset.for.split(' ').includes(driver.value)));
    driver.addEventListener('change', show);
    show();
})();
</script>
@endsection
