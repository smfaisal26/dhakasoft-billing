@extends('layouts.app')
@section('title', config('app.sms_only') ? 'ড্যাশবোর্ড' : 'BULK SMS')
@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-6"><h1 class="text-2xl font-bold">{{ config('app.sms_only') ? 'ড্যাশবোর্ড' : 'BULK SMS' }}</h1>
    <div class="flex gap-2"><a href="{{ route('client.sms.topup') }}" class="border bg-white rounded-lg px-4 py-2 font-semibold">টাকা যোগ করুন</a><a href="{{ route('client.sms.compose') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">SMS পাঠান</a></div></div>
@unless($user->canUseSms())<div class="bg-rose-50 border border-rose-200 rounded-xl p-4 mb-6">আপনার SMS অ্যাকাউন্ট বন্ধ আছে। সাপোর্টে যোগাযোগ করুন।</div>@endunless
@include('client._unpaid')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">SMS ব্যালান্স</div><div class="text-3xl font-bold text-indigo-700">{{ \App\Services\Sms\SmsMoney::format($user->sms_balance) }}</div><div class="text-xs text-slate-500 mt-1">প্রতি SMS {{ \App\Services\Sms\SmsRates::label($user, false) }}</div></div>
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">আজ পাঠানো</div><div class="text-3xl font-bold">{{ number_format($stats['today']) }}</div></div>
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">এই মাসে পাঠানো</div><div class="text-3xl font-bold">{{ number_format($stats['month']) }}</div></div>
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">শিডিউল করা</div><div class="text-3xl font-bold">{{ number_format($stats['scheduled']) }}</div></div>
</div>
<div class="bg-white rounded-xl shadow mb-8"><div class="flex justify-between p-5 border-b"><h2 class="font-semibold">সাম্প্রতিক ক্যাম্পেইন</h2><a class="text-sm text-indigo-600" href="{{ route('client.sms.campaigns') }}">সব দেখুন</a></div>@include('client.sms._campaigns')</div>
<div class="bg-white rounded-xl shadow"><h2 class="p-5 border-b font-semibold">টাকার হিসাব</h2>@include('client.sms._transactions')</div>
@endsection
