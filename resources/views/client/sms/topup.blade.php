@extends('layouts.app')
@section('title', 'SMS ব্যালান্সে টাকা যোগ')
@section('content')
@if($packs->isNotEmpty())
<h2 class="text-2xl font-bold text-center mb-6">Bulk SMS প্যাকেজ</h2>
<div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3 mb-10">
    @foreach($packs as $pack)@include('partials.sms-pack', ['pack' => $pack])@endforeach
</div>
@endif
<div class="max-w-xl mx-auto space-y-6">
    <h1 class="text-2xl font-bold">SMS ব্যালান্সে টাকা যোগ</h1>
    <div class="bg-white rounded-xl shadow p-6 grid grid-cols-3 gap-4">
        @foreach([['ব্যালান্স', \App\Services\Sms\SmsMoney::format($user->sms_balance)], ['প্রতি SMS', \App\Services\Sms\SmsRates::label($user, false)], ['ব্র্যান্ড নামে', \App\Services\Sms\SmsRates::label($user, true)]] as [$l, $v])
            <div><div class="text-sm text-slate-500">{{ $l }}</div><div class="text-xl font-bold text-indigo-700">{{ $v }}</div></div>
        @endforeach
    </div>
    @if($user->smsParent)
        <div class="bg-white rounded-xl shadow p-6">আপনার অ্যাকাউন্টে টাকা যোগ করেন <b>{{ $user->smsParent->company ?: $user->smsParent->name }}</b>। যোগাযোগ করুন: {{ $user->smsParent->phone ?: $user->smsParent->email }}</div>
    @else
        <form method="POST" action="{{ route('client.sms.topup.store') }}" class="bg-white rounded-xl shadow p-6 space-y-3">@csrf
            <label for="amount" class="font-semibold block">কত টাকা যোগ করবেন</label><input id="amount" type="number" name="amount" min="{{ \App\Models\Setting::get('sms_min_topup') }}" step="1" value="{{ old('amount') }}" required class="w-full border rounded-lg px-3 py-2 text-lg">
            <p class="text-xs text-slate-500">সর্বনিম্ন {{ \App\Models\Setting::get('currency_symbol') }}{{ \App\Models\Setting::get('sms_min_topup') }}। ইনভয়েস পেমেন্ট হলেই ব্যালান্সে যোগ হয়।</p>
            <button class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold">ইনভয়েস তৈরি করুন</button></form>
    @endif
    <p class="text-sm text-slate-500">ইংরেজিতে ১৬০ আর বাংলায় ৭০ অক্ষর পর্যন্ত ১ SMS। SMS পাঠালে রেট অনুযায়ী ব্যালান্স থেকে টাকা কাটে।</p>
</div>
@endsection
