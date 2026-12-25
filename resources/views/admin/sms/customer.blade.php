@extends('layouts.app')
@section('title', $customer->name)
@section('content')
<div class="mb-6"><a href="{{ route('admin.sms.customers') }}" class="text-sm text-indigo-600">&larr; সব কাস্টমার</a><h1 class="text-2xl font-bold">{{ $customer->name }}</h1><div class="text-sm text-slate-500">{{ $customer->email }} &middot; {{ $customer->phone }}@if($customer->smsParent) &middot; <a class="text-indigo-600" href="{{ route('admin.sms.customers.show', $customer->smsParent) }}">{{ $customer->smsParent->name }}</a>-এর ক্লায়েন্ট @endif</div></div>
@php($in = 'w-full border rounded-lg px-3 py-2')
@php($money = \App\Services\Sms\SmsMoney::class)
@php($rates = \App\Services\Sms\SmsRates::class)
@php($mode = old('rate_mode', $customer->sms_rate || $customer->sms_masking_rate ? 'own' : 'default'))
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <form method="POST" action="{{ route('admin.sms.customers.balance', $customer) }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
        <div><h2 class="font-semibold">ব্যালান্স</h2><div class="text-3xl font-bold text-indigo-700">{{ $money::format($customer->sms_balance) }}</div></div>
        <div><label for="amount" class="block text-sm mb-1">টাকার পরিমাণ</label><input id="amount" type="number" name="amount" min="0.01" step="0.01" required placeholder="500" class="{{ $in }}"></div>
        <div><label for="note" class="block text-sm mb-1">নোট (কাস্টমারও দেখবে)</label><input id="note" name="note" maxlength="150" class="{{ $in }}"></div>
        <div class="flex gap-2"><button name="direction" value="add" class="flex-1 bg-indigo-600 text-white rounded-lg py-2 font-semibold">যোগ করুন</button><button name="direction" value="take" class="flex-1 border border-rose-300 text-rose-700 rounded-lg py-2 font-semibold">রিফান্ড</button></div>
        <p class="text-xs text-slate-500">রিফান্ড করলে SMS ব্যালান্স থেকে টাকা কমে। টাকাটা কাস্টমারকে আপনি নিজে ফেরত দেবেন।</p>
    </form>
    <form method="POST" action="{{ route('admin.sms.customers.update', $customer) }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
        <h2 class="font-semibold">রেট</h2>
        <label class="flex items-start gap-2 text-sm"><input type="radio" name="rate_mode" value="default" class="mt-1" @checked($mode === 'default')><span>সবার জন্য যে রেট<span class="block text-xs text-slate-500">প্রতি SMS {{ $rates::shared($customer, false) }}, ব্র্যান্ড নামে {{ $rates::shared($customer, true) }}</span></span></label>
        <label class="flex items-start gap-2 text-sm"><input type="radio" name="rate_mode" value="own" class="mt-1" @checked($mode === 'own')><span>এই ক্লায়েন্টের আলাদা রেট</span></label>
        <div id="own-rates" class="grid grid-cols-2 gap-2">@foreach(['sms_rate' => 'প্রতি SMS (টাকা)', 'sms_masking_rate' => 'ব্র্যান্ড নামে (টাকা)'] as $f => $l)<div><label for="{{ $f }}" class="block text-xs mb-1">{{ $l }}</label><input id="{{ $f }}" type="number" step="0.0001" min="0" name="{{ $f }}" value="{{ old($f, $customer->$f ? $money::toTaka($customer->$f) : '') }}" class="{{ $in }}"></div>@endforeach</div>
        <div><label for="sms_role" class="block text-sm mb-1">অ্যাকাউন্টের ধরন</label><select id="sms_role" name="sms_role" class="{{ $in }}"><option value="client" @selected(! $customer->isSmsReseller())>ক্লায়েন্ট</option><option value="reseller" @selected($customer->isSmsReseller())>রিসেলার (নিজের ক্লায়েন্ট বানাতে পারবে)</option></select></div>
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">রেট সেভ</button>
    </form>
    <form method="POST" action="{{ route('admin.sms.customers.menu', $customer) }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
        @php($menu = $customer->sms_menu === null ? 'default' : ($customer->sms_menu ? 'on' : 'off'))
        <h2 class="font-semibold">BULK SMS মেনু</h2>
        <p class="text-sm">এখন: <b class="{{ $customer->hasSmsMenu() ? 'text-emerald-700' : 'text-rose-700' }}">{{ $customer->hasSmsMenu() ? 'পাচ্ছে' : 'পাচ্ছে না' }}</b></p>
        @foreach(['on' => 'মেনু পাবে', 'off' => 'মেনু পাবে না', 'default' => $customer->smsParent ? 'রিসেলার যা পায় তাই' : 'সবার জন্য যে সেটিং'] as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="radio" name="menu" value="{{ $k }}" @checked($menu === $k)> {{ $l }}</label>@endforeach
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">মেনু সেভ</button>
        @unless($customer->canUseSms())<p class="text-xs text-rose-700">এই অ্যাকাউন্ট থেকে SMS পাঠানো বন্ধ আছে।</p>@endunless
        <p class="text-xs text-slate-500">মেনু না পেলে SMS পাঠাতে বা API ব্যবহার করতে পারবে না।</p>
    </form>
</div>
<script>
(() => {
    const show = () => document.getElementById('own-rates').classList.toggle('hidden', document.querySelector('[name=rate_mode]:checked').value !== 'own');
    document.querySelectorAll('[name=rate_mode]').forEach(el => el.addEventListener('change', show));
    show();
})();
</script>
@if($customer->smsClients->isNotEmpty())<div class="bg-white rounded-xl shadow mb-6"><h2 class="p-5 border-b font-semibold">এই রিসেলারের ক্লায়েন্ট</h2>@foreach($customer->smsClients as $c)<a href="{{ route('admin.sms.customers.show', $c) }}" class="flex justify-between p-3 border-t text-sm hover:bg-slate-50"><span class="text-indigo-600">{{ $c->name }}</span><b>{{ \App\Services\Sms\SmsMoney::format($c->sms_balance) }}</b></a>@endforeach</div>@endif
<div class="bg-white rounded-xl shadow mb-6"><h2 class="p-5 border-b font-semibold">ক্যাম্পেইন</h2>@include('client.sms._campaigns', ['admin' => true])</div>
<div class="bg-white rounded-xl shadow"><h2 class="p-5 border-b font-semibold">টাকার হিসাব</h2>@include('client.sms._transactions')</div>
@endsection
