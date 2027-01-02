@extends('layouts.app')
@section('title', $customer->name)
@section('content')
<div class="mb-6"><a href="{{ route('admin.sms.customers') }}" class="text-sm text-indigo-600">&larr; সব কাস্টমার</a><h1 class="text-2xl font-bold">{{ $customer->name }}</h1><div class="text-sm text-slate-500">{{ $customer->email }} &middot; {{ $customer->phone }}@if($customer->smsParent) &middot; <a class="text-indigo-600" href="{{ route('admin.sms.customers.show', $customer->smsParent) }}">{{ $customer->smsParent->name }}</a>-এর ক্লায়েন্ট @endif</div></div>
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    @include('admin.sms._money')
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
<div class="mb-6">@include('admin.sms._reseller-clients')</div>
<div class="bg-white rounded-xl shadow mb-6"><h2 class="p-5 border-b font-semibold">ক্যাম্পেইন</h2>@include('client.sms._campaigns', ['admin' => true])</div>
<div class="bg-white rounded-xl shadow"><h2 class="p-5 border-b font-semibold">টাকার হিসাব</h2>@include('client.sms._transactions')</div>
@endsection
