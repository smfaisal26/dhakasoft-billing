@extends('layouts.app')
@section('title', 'অর্ডার: '.$product->name)
@section('content')
@if($product->isSmsPack())
<form method="POST" class="max-w-md mx-auto">@csrf
    <input type="hidden" name="billing_cycle" value="once">
    @include('partials.sms-pack', ['pack' => $product, 'confirm' => true])
    <p class="text-sm text-slate-500 text-center mt-4">পেমেন্ট হলেই টাকা আপনার SMS ব্যালান্সে যোগ হবে।</p>
</form>
@else
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
    <p class="text-sm text-slate-500 whitespace-pre-line mt-2">{{ $product->description }}</p>
    <form method="POST" class="mt-6 space-y-5">@csrf
        <div>
            <label class="block text-sm font-semibold mb-2">বিলিং সাইকেল</label>
            @foreach($product->cycles() as $cycle => $price)
                <label class="flex items-center justify-between border rounded-lg px-4 py-3 mb-2 cursor-pointer has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                    <span><input type="radio" name="billing_cycle" value="{{ $cycle }}" {{ $loop->first ? 'checked' : '' }}> {{ $cycle === 'yearly' ? 'বার্ষিক' : 'মাসিক' }}</span>
                    <b>{{ \App\Services\Billing::money($price) }}</b>
                </label>
            @endforeach
        </div>
        @if($product->type !== \App\Models\Product::SMS)
        <div>
            <label class="block text-sm font-semibold mb-2">ডোমেইন {{ $product->requires_domain ? '*' : '(ঐচ্ছিক)' }}</label>
            <input name="domain" value="{{ old('domain') }}" placeholder="example.com" class="w-full border rounded-lg px-3 py-2" {{ $product->requires_domain ? 'required' : '' }}>
        </div>
        @endif
        @if($hasCoupons)
        <div>
            <label class="block text-sm font-semibold mb-2">কুপন কোড (ঐচ্ছিক)</label>
            <input name="coupon" value="{{ old('coupon') }}" class="w-full border rounded-lg px-3 py-2 uppercase">
        </div>
        @endif
        @if((float) $product->setup_fee > 0)<p class="text-sm text-slate-600">সেটআপ ফি: {{ \App\Services\Billing::money($product->setup_fee) }} (একবার)</p>@endif
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold">অর্ডার কনফার্ম ও ইনভয়েস তৈরি</button>
    </form>
</div>
@endif
@endsection
