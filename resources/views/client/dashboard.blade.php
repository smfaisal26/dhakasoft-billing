@extends('layouts.app')
@section('title', 'ড্যাশবোর্ড')
@section('content')
<h1 class="text-2xl font-bold mb-6">স্বাগতম, {{ auth()->user()->name }}</h1>
<div class="grid sm:grid-cols-3 gap-4 mb-8">
    @if(config('app.sms_only') && auth()->user()->hasSmsMenu())
    <a href="{{ route('client.sms.index') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">SMS ব্যালান্স</div><div class="text-3xl font-bold text-indigo-700">{{ \App\Services\Sms\SmsMoney::format(auth()->user()->sms_balance) }}</div></a>
    @endif
    @if(auth()->user()->hasMenu('services'))
    <a href="{{ route('client.services') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">চালু সার্ভিস</div><div class="text-3xl font-bold">{{ $activeServices }}</div></a>
    @endif
    @if(auth()->user()->hasMenu('invoices'))
    <a href="{{ route('client.invoices') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">বকেয়া ইনভয়েস</div><div class="text-3xl font-bold text-amber-600">{{ $unpaidInvoices->count() }}</div></a>
    @endif
    @if(auth()->user()->hasMenu('tickets'))
    <a href="{{ route('client.tickets') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">খোলা টিকেট</div><div class="text-3xl font-bold">{{ $openTickets }}</div></a>
    @endif
</div>
@if($unpaidInvoices->isNotEmpty())
<div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-8">
    <h2 class="font-semibold mb-3">পেমেন্ট বাকি আছে</h2>
    @foreach($unpaidInvoices as $inv)
        <div class="flex justify-between items-center py-2 border-t border-amber-200 first:border-0">
            <span>{{ $inv->number }} &middot; ডিউ {{ $inv->due_date->format('d M Y') }} @if($inv->isOverdue()) @include('partials.status', ['s' => 'overdue']) @endif</span>
            <span class="flex items-center gap-3"><b>{{ \App\Services\Billing::money($inv->total) }}</b><a href="{{ route('client.invoices.show', $inv) }}" class="bg-indigo-600 text-white rounded px-3 py-1 text-sm">পে করুন</a></span>
        </div>
    @endforeach
</div>
@endif
@if(config('app.sms_only') && auth()->user()->hasSmsMenu())
<div class="flex flex-wrap gap-3 mb-8">
    <a href="{{ route('client.sms.compose') }}" class="bg-indigo-600 text-white rounded-lg px-5 py-2.5 font-semibold">SMS পাঠান</a>
    <a href="{{ route('client.sms.campaigns') }}" class="border bg-white rounded-lg px-5 py-2.5 font-semibold">রিপোর্ট</a>
    <a href="{{ route('client.sms.topup') }}" class="border bg-white rounded-lg px-5 py-2.5 font-semibold">টাকা যোগ করুন</a>
</div>
@endif
@if(auth()->user()->hasMenu('services'))
<div class="bg-white rounded-xl shadow">
    <div class="flex justify-between items-center p-5 border-b"><h2 class="font-semibold">সাম্প্রতিক সার্ভিস</h2>@if(auth()->user()->hasMenu('order'))<a href="{{ route('home') }}" class="text-sm text-indigo-600">+ নতুন অর্ডার</a>@endif</div>
    @include('client._services_table', ['services' => $services])
</div>
@endif
@endsection
