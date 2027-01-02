@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
@php($m = fn ($v) => \App\Services\Billing::money($v))
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">ড্যাশবোর্ড</h1>
    <form method="POST" action="{{ route('admin.cron.run') }}">@csrf<button class="text-sm border bg-white rounded-lg px-4 py-2" title="রিনিউয়াল ইনভয়েস, রিমাইন্ডার, সাসপেনশন">বিলিং ক্রন এখন চালান</button></form>
</div>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">এই মাসের সেল</div><div class="text-2xl font-bold text-emerald-600">{{ $m($stats['income_month']) }}</div></div>
    <a href="{{ route('admin.invoices', ['status' => 'unpaid']) }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">মোট বকেয়া</div><div class="text-2xl font-bold text-amber-600">{{ $m($stats['unpaid_total']) }}</div><div class="text-xs text-rose-600">{{ $stats['overdue_count'] }}টি ওভারডিউ</div></a>
    <a href="{{ route('admin.clients') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">{{ config('app.sms_only') ? 'ক্লায়েন্ট' : 'ক্লায়েন্ট / চালু সার্ভিস' }}</div><div class="text-2xl font-bold">{{ $stats['clients'] }}@unless(config('app.sms_only')) / {{ $stats['active_services'] }}@endunless</div></a>
    <a href="{{ route('admin.tickets') }}" class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">উত্তরের অপেক্ষায় টিকেট</div><div class="text-2xl font-bold">{{ $stats['open_tickets'] }}</div></a>
</div>
@if($stats['pending_manual'])
    <a href="{{ route('admin.payments', ['status' => 'pending', 'gateway' => 'manual']) }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-8">⚠️ {{ $stats['pending_manual'] }}টি ম্যানুয়াল পেমেন্ট যাচাইয়ের অপেক্ষায় &rarr;</a>
@endif
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl shadow p-5">
        <h2 class="font-semibold mb-4">গত ৬ মাসের আয়</h2>
        @php($max = max(1, $monthly->max() ?? 1))
        @for($i = 5; $i >= 0; $i--)
            @php($month = now()->startOfMonth()->subMonths($i))
            @php($k = $month->format('Y-m'))
            <div class="flex items-center gap-2 text-sm mb-2"><span class="w-16 text-slate-500">{{ $month->format('M y') }}</span><div class="flex-1 bg-slate-100 rounded h-5"><div class="bg-indigo-500 h-5 rounded" style="width: {{ round(($monthly[$k] ?? 0) / $max * 100) }}%"></div></div><span class="w-24 text-right">{{ $m($monthly[$k] ?? 0) }}</span></div>
        @endfor
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl shadow">
        <div class="p-5 border-b font-semibold">সাম্প্রতিক ইনভয়েস</div>
        @include('admin._invoices_table', ['invoices' => $recentInvoices])
    </div>
</div>
@endsection
