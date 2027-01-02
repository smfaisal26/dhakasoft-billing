@extends('layouts.app')
@section('title', 'প্রোডাক্ট')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">{{ config('app.sms_only') ? 'SMS প্যাকেজ' : 'প্রোডাক্ট / প্ল্যান' }}</h1><a href="{{ route('admin.products.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">{{ config('app.sms_only') ? '+ নতুন প্যাকেজ' : '+ নতুন প্রোডাক্ট' }}</a></div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th><th class="p-3">টাইপ</th>@if(config('app.sms_only'))<th class="p-3" colspan="2">দাম</th>@else<th class="p-3">মাসিক</th><th class="p-3">বার্ষিক</th><th class="p-3">সেটআপ</th><th class="p-3">সার্ভিস</th>@endif<th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($products as $p)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a></td><td class="p-3">{{ $p->typeLabel() }}</td>
            @if($p->isSmsPack())
            <td class="p-3" colspan="2">{{ \App\Services\Billing::money($p->price_once) }} <span class="text-slate-500">({{ number_format($p->smsQuantity()) }} SMS, {{ $p->smsRateLabel() }}/SMS)</span></td>
            @else
            <td class="p-3">{{ $p->price_monthly !== null ? \App\Services\Billing::money($p->price_monthly) : '-' }}</td>
            <td class="p-3">{{ $p->price_yearly !== null ? \App\Services\Billing::money($p->price_yearly) : '-' }}</td>
            @endif
            @unless(config('app.sms_only'))
            <td class="p-3">{{ \App\Services\Billing::money($p->setup_fee) }}</td><td class="p-3">{{ $p->services_count }}</td>
            @endunless
            <td class="p-3">@include('partials.status', ['s' => $p->active ? 'active' : 'inactive'])</td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-slate-500">কোনো প্রোডাক্ট নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
