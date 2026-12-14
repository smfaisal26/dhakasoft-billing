@extends('layouts.app')
@section('title', 'সেটিংস')
@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">সেটিংস</h1>
    <form method="POST" class="space-y-4">@csrf
        @php($labels = ['company_name' => 'কোম্পানির নাম', 'company_address' => 'ঠিকানা', 'company_email' => 'ইমেইল', 'company_phone' => 'ফোন', 'currency' => 'কারেন্সি কোড', 'currency_symbol' => 'কারেন্সি চিহ্ন', 'invoice_prefix' => 'ইনভয়েস প্রিফিক্স', 'invoice_days_before_due' => 'ডিউর কত দিন আগে রিনিউয়াল ইনভয়েস', 'reminder_days_before_due' => 'ডিউর কত দিন আগে রিমাইন্ডার', 'suspend_days_after_due' => 'ডিউর কত দিন পর সাসপেন্ড', 'manual_payment_instructions' => 'ম্যানুয়াল পেমেন্ট নির্দেশনা'])
        @foreach($labels as $k => $l)
            <div><label class="block text-sm mb-1">{{ $l }}</label>
            @if(in_array($k, ['company_address', 'manual_payment_instructions']))
                <textarea name="{{ $k }}" rows="3" class="w-full border rounded-lg px-3 py-2">{{ old($k, $s[$k]) }}</textarea>
            @else
                <input name="{{ $k }}" value="{{ old($k, $s[$k]) }}" class="w-full border rounded-lg px-3 py-2">
            @endif</div>
        @endforeach
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    <div class="mt-8 text-sm text-slate-600 bg-slate-50 rounded-lg p-4">
        <b>পেমেন্ট গেটওয়ে:</b> bKash ও SSLCommerz-এর API কী <code>.env</code> ফাইলে দিন (README দেখুন)।
        bKash: {{ app(\App\Services\Gateways\BkashGateway::class)->enabled() ? '✅ চালু' : '❌ কনফিগ করা হয়নি' }} &middot;
        SSLCommerz: {{ app(\App\Services\Gateways\SslcommerzGateway::class)->enabled() ? '✅ চালু' : '❌ কনফিগ করা হয়নি' }}
    </div>
</div>
@endsection
