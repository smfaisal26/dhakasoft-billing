@extends('layouts.app')
@section('title', 'ক্লায়েন্ট')
@section('content')
@php($smsOnly = (bool) config('app.sms_only'))
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold">ক্লায়েন্ট</h1>
    <form class="flex flex-wrap gap-2"><input name="q" value="{{ request('q') }}" placeholder="নাম, ইমেইল বা মোবাইল" class="border rounded-lg px-3 py-2 text-sm min-w-0">@if($smsOnly)<select name="role" aria-label="ধরন" class="border rounded-lg px-3 py-2 text-sm"><option value="">সবাই</option><option value="reseller" @selected(request('role') === 'reseller')>শুধু রিসেলার</option></select>@endif<button class="bg-white border rounded-lg px-3 text-sm">খুঁজুন</button></form>
    <a href="{{ route('admin.clients.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন ক্লায়েন্ট</a>
</div>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th>@if($smsOnly)<th class="p-3">ধরন</th><th class="p-3 text-right">রেট</th><th class="p-3 text-right">ব্যালান্স</th>@else<th class="p-3">ইমেইল</th><th class="p-3">মোবাইল</th><th class="p-3">সার্ভিস</th>@endif<th class="p-3">যোগদান</th><th class="p-3">স্ট্যাটাস</th><th class="p-3"></th></tr></thead>
    <tbody>
    @forelse($clients as $c)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.clients.show', $c) }}">{{ $c->name }}</a><div class="text-xs text-slate-500">{{ $c->company }}@if($smsOnly)<div>{{ $c->email }}</div><div>{{ $c->phone }}</div>@endif</div></td>
            @if($smsOnly)
            <td class="p-3">@include('admin.sms._type', ['customer' => $c])</td>
            <td class="p-3 text-right">{{ \App\Services\Sms\SmsRates::label($c, false) }}@if($c->sms_rate)<div class="text-xs text-slate-500">আলাদা রেট</div>@endif</td>
            <td class="p-3 text-right font-semibold">{{ \App\Services\Sms\SmsMoney::format($c->sms_balance) }}</td>
            @else
            <td class="p-3">{{ $c->email }}</td><td class="p-3">{{ $c->phone }}</td><td class="p-3">{{ $c->services_count }}</td>
            @endif
            <td class="p-3">{{ $c->created_at->format('d M Y') }}</td><td class="p-3">@include('partials.status', ['s' => $c->status])@if($smsOnly && ! $c->hasSmsMenu())<div class="text-xs text-rose-700 mt-1">SMS মেনু বন্ধ</div>@endif</td>
            <td class="p-3"><div class="flex justify-end gap-2">@if($smsOnly)<a href="{{ route('admin.clients.show', $c) }}" class="border rounded-lg px-3 py-1 whitespace-nowrap">ব্যালান্স ও রেট</a>@endif @unless($c->isAdmin())<form method="POST" action="{{ route('admin.clients.login', $c) }}">@csrf<button class="border border-indigo-200 text-indigo-700 hover:bg-indigo-50 rounded-lg px-3 py-1 whitespace-nowrap">প্যানেলে লগইন</button></form><a href="{{ route('admin.clients.delete', $c) }}" class="border border-rose-300 text-rose-700 rounded-lg px-3 py-1">ডিলিট</a>@endunless</div></td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-slate-500">কোনো ক্লায়েন্ট নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $clients->links() }}</div>
@endsection
