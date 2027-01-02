@extends('layouts.app')
@section('title', 'ড্যাশবোর্ড')
@section('content')
<h1 class="text-2xl font-bold mb-6">স্বাগতম, {{ auth()->user()->name }}</h1>
<div class="grid sm:grid-cols-3 gap-4 mb-8">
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
@include('client._unpaid')
@if(auth()->user()->hasMenu('services'))
<div class="bg-white rounded-xl shadow">
    <div class="flex justify-between items-center p-5 border-b"><h2 class="font-semibold">সাম্প্রতিক সার্ভিস</h2>@if(auth()->user()->hasMenu('order'))<a href="{{ route('home') }}" class="text-sm text-indigo-600">+ নতুন অর্ডার</a>@endif</div>
    @include('client._services_table', ['services' => $services])
</div>
@endif
@endsection
