@extends('layouts.app')
@section('title', 'SMS কিনুন')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">SMS কিনুন</h1><div class="text-sm">ব্যালান্স: <b class="text-indigo-700">{{ number_format($user->sms_balance) }}</b> ক্রেডিট</div></div>
@if($user->smsParent)
    <div class="bg-white rounded-xl shadow p-6">আপনার অ্যাকাউন্টে SMS ক্রেডিট দেন <b>{{ $user->smsParent->company ?: $user->smsParent->name }}</b>। কিনতে যোগাযোগ করুন: {{ $user->smsParent->phone ?: $user->smsParent->email }}</div>
@else
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($packages as $p)
        <div class="bg-white rounded-xl shadow p-6 flex flex-col"><div class="font-semibold text-lg">{{ $p->name }}</div><div class="text-3xl font-bold my-2">{{ number_format($p->credits) }} <span class="text-base font-normal text-slate-500">SMS</span></div><div class="text-xl font-semibold text-indigo-700">{{ \App\Services\Billing::money($p->price) }}</div><div class="text-sm text-slate-500 mb-5">প্রতি SMS {{ \App\Models\Setting::get('currency_symbol') }}{{ rtrim(rtrim(number_format($p->rate(), 3), '0'), '.') }}</div>
            <form method="POST" action="{{ route('client.sms.packages.buy', $p) }}" class="mt-auto">@csrf<button class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold">কিনুন</button></form></div>
    @empty <p class="text-slate-500">এখন কোনো প্যাকেজ নেই। সাপোর্টে যোগাযোগ করুন।</p> @endforelse
    </div>
    <p class="text-sm text-slate-500 mt-6">১ ক্রেডিটে সাধারণ নম্বর থেকে ১টি SMS যায়। ইংরেজিতে ১৬০ আর বাংলায় ৭০ অক্ষর পর্যন্ত ১ SMS। ব্র্যান্ড নামে প্রতি SMS-এ {{ \App\Services\Sms\CampaignBuilder::creditsPerPart('A') }} ক্রেডিট লাগে।</p>
@endif
@endsection
