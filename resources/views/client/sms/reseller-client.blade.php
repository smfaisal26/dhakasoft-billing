@extends('layouts.app')
@section('title', $client->name)
@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-6"><div><a href="{{ route('client.sms.reseller') }}" class="text-sm text-indigo-600">&larr; সব ক্লায়েন্ট</a><h1 class="text-2xl font-bold">{{ $client->name }} @include('partials.status', ['s' => $client->sms_active ? 'active' : 'inactive'])</h1><div class="text-sm text-slate-500">{{ $client->email }} &middot; {{ $client->phone }}</div></div>
    <form method="POST" action="{{ route('client.sms.reseller.toggle', $client) }}">@csrf<button class="border bg-white rounded-lg px-4 py-2 text-sm">{{ $client->sms_active ? 'SMS বন্ধ করুন' : 'SMS চালু করুন' }}</button></form></div>
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">ক্লায়েন্টের ব্যালান্স</div><div class="text-3xl font-bold text-indigo-700">{{ \App\Services\Sms\SmsMoney::format($client->sms_balance) }}</div><div class="text-sm text-slate-500 mt-2">আপনার ব্যালান্স: {{ \App\Services\Sms\SmsMoney::format($user->sms_balance) }}</div></div>
    <form method="POST" action="{{ route('client.sms.reseller.transfer', $client) }}" class="lg:col-span-2 bg-white rounded-xl shadow p-5">@csrf<label for="amount" class="font-semibold block mb-3">ব্যালান্স দিন বা ফেরত নিন (টাকা)</label><div class="flex flex-wrap gap-2"><input id="amount" type="number" name="amount" min="0.01" step="0.01" required class="flex-1 min-w-[140px] border rounded-lg px-3 py-2"><button name="direction" value="give" class="bg-indigo-600 text-white rounded-lg px-5 py-2 font-semibold">দিন</button><button name="direction" value="take" class="border rounded-lg px-5 py-2">ফেরত নিন</button></div></form>
</div>
<form method="POST" action="{{ route('client.sms.reseller.rates', $client) }}" class="bg-white rounded-xl shadow p-5 mb-6">@csrf<h2 class="font-semibold mb-3">এই ক্লায়েন্টের রেট</h2><div class="flex flex-wrap items-end gap-3">@include('client.sms._reseller-rates')<button class="border rounded-lg px-5 py-2 font-semibold">রেট সেভ</button></div></form>
<div class="bg-white rounded-xl shadow mb-6"><h2 class="p-5 border-b font-semibold">টাকার হিসাব</h2>@include('client.sms._transactions')</div>
<div class="bg-white rounded-xl shadow overflow-x-auto"><h2 class="p-5 border-b font-semibold">সাম্প্রতিক ব্যবহার</h2><table class="w-full text-sm">
    @forelse($campaigns as $c)<tr class="border-t"><td class="p-3">{{ $c->created_at->format('d M, h:i A') }}</td><td class="p-3">{{ number_format($c->total) }} নম্বর</td><td class="p-3 text-emerald-700">{{ number_format($c->sent_count) }} গেছে</td><td class="p-3">{{ \App\Services\Sms\SmsMoney::format($c->cost) }}</td><td class="p-3">@include('client.sms._status', ['s' => $c->status])</td></tr>
    @empty <tr><td class="p-6 text-center text-slate-500">এখনো SMS পাঠায়নি।</td></tr> @endforelse</table></div>
@endsection
