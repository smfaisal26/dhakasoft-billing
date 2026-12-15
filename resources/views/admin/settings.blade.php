@extends('layouts.app')
@section('title', 'সেটিংস')
@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">সেটিংস</h1>
    <form method="POST" class="space-y-4">@csrf
        @php($labels = ['company_name' => 'কোম্পানির নাম', 'company_address' => 'ঠিকানা', 'company_email' => 'অ্যাডমিন ইমেইল (নোটিফিকেশন এখানে আসে)', 'support_email' => 'সাপোর্ট ইমেইল (ফুটার ও ইনভয়েসে দেখাবে)', 'company_phone' => 'হেল্পলাইন / ফোন', 'currency' => 'কারেন্সি কোড', 'currency_symbol' => 'কারেন্সি চিহ্ন', 'invoice_prefix' => 'ইনভয়েস প্রিফিক্স', 'invoice_days_before_due' => 'ডিউর কত দিন আগে রিনিউয়াল ইনভয়েস', 'reminder_days_before_due' => 'ডিউর কত দিন আগে রিমাইন্ডার', 'suspend_days_after_due' => 'ডিউর কত দিন পর সাসপেন্ড'])
        @foreach($labels as $k => $l)
            <div><label class="block text-sm mb-1">{{ $l }}</label>
            @if(in_array($k, ['company_address', 'manual_payment_instructions']))
                <textarea name="{{ $k }}" rows="3" class="w-full border rounded-lg px-3 py-2">{{ old($k, $s[$k]) }}</textarea>
            @else
                <input name="{{ $k }}" value="{{ old($k, $s[$k]) }}" class="w-full border rounded-lg px-3 py-2">
            @endif</div>
        @endforeach
        <h2 class="text-lg font-bold pt-4 border-t">ম্যানুয়াল পেমেন্ট (bKash / নগদ / রকেট)</h2>
        <p class="text-xs text-slate-500">যে নম্বর খালি রাখবেন, সেটা ক্লায়েন্টকে দেখানো হবে না।</p>
        @foreach(\App\Services\ManualPaymentMethods::METHODS as $key => $meta)
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2"><label class="block text-sm mb-1">{{ $meta['label'] }} নম্বর</label><input name="{{ $key }}_manual_number" value="{{ old($key.'_manual_number', $s[$key.'_manual_number']) }}" placeholder="01XXXXXXXXX" class="w-full border rounded-lg px-3 py-2 font-mono"></div>
                <div><label class="block text-sm mb-1">অ্যাকাউন্ট টাইপ</label><select name="{{ $key }}_manual_type" class="w-full border rounded-lg px-3 py-2">@foreach(\App\Services\ManualPaymentMethods::TYPES as $type => $action)<option value="{{ $type }}" @selected(old($key.'_manual_type', $s[$key.'_manual_type']) === $type)>{{ ucfirst($type) }} ({{ $action }})</option>@endforeach</select></div>
            </div>
        @endforeach
        <div><label class="block text-sm mb-1">ব্যাংক অ্যাকাউন্টের তথ্য (ঐচ্ছিক)</label><textarea name="bank_details" rows="3" placeholder="Bank: ..., A/C Name: ..., A/C No: ..., Branch: ..." class="w-full border rounded-lg px-3 py-2">{{ old('bank_details', $s['bank_details']) }}</textarea></div>
        <div><label class="block text-sm mb-1">ক্লায়েন্টের জন্য অতিরিক্ত নির্দেশনা</label><textarea name="manual_payment_instructions" rows="3" class="w-full border rounded-lg px-3 py-2">{{ old('manual_payment_instructions', $s['manual_payment_instructions']) }}</textarea></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    <div class="mt-8 text-sm text-slate-600 bg-slate-50 rounded-lg p-4">
        <b>পেমেন্ট গেটওয়ে:</b> bKash ও SSLCommerz-এর API কী <code>.env</code> ফাইলে দিন (README দেখুন)।
        bKash: {{ app(\App\Services\Gateways\BkashGateway::class)->enabled() ? '✅ চালু' : '❌ কনফিগ করা হয়নি' }} &middot;
        SSLCommerz: {{ app(\App\Services\Gateways\SslcommerzGateway::class)->enabled() ? '✅ চালু' : '❌ কনফিগ করা হয়নি' }}
    </div>
</div>
@endsection
