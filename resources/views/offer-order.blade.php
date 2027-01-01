@extends('layouts.app')
@section('title', \App\Services\NewYearOffer::TITLE)
@php($en = auth()->guest())
@php($money = fn ($value): string => $offer::money($value))
@php($ready = $domain && ! $problem)
@section('content')
<div class="max-w-xl mx-auto">
    <h1 class="text-3xl font-bold">{{ $en ? $offer::TITLE : 'নিউ ইয়ার অফার ২০২৭' }}</h1>
    <p class="mt-1 text-slate-600">{{ $en ? '.com domain + 1 year hosting' : '.com ডোমেইন + ১ বছরের হোস্টিং' }}</p>
    <form method="GET" action="{{ route('offer.order') }}" class="mt-6 flex gap-2">
        <label for="offer-domain" class="sr-only">{{ $en ? 'The .com name you want' : 'যে .com নামটা চান' }}</label>
        <input id="offer-domain" name="domain" value="{{ $domain ?? $typed }}" required maxlength="190" autocapitalize="none" autocomplete="off" spellcheck="false" placeholder="yourbusiness.com" class="flex-1 min-w-0 border rounded-xl px-4 py-3 text-lg">
        <button class="{{ $ready ? 'bg-white border text-slate-800' : 'bg-indigo-600 text-white' }} rounded-xl px-5 font-semibold">{{ $en ? 'Check' : 'দেখুন' }}</button>
    </form>
    @if($problem)
    <p role="alert" class="mt-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3">{{ match($problem) {
        'invalid' => $en ? 'Enter a .com name with English letters, numbers and hyphens only, such as yourbusiness.com.' : 'শুধু ইংরেজি অক্ষর, সংখ্যা আর হাইফেন দিয়ে একটা .com নাম লিখুন, যেমন yourbusiness.com।',
        'ordered' => $en ? "{$domain} has already been ordered. Try another name." : "{$domain} আগেই অর্ডার করা হয়েছে। আপনার অর্ডার হলে ইনভয়েস মেনুতে দেখুন, না হলে অন্য নাম দিন।",
        'taken' => $en ? "{$domain} is already registered. Try another name." : "{$domain} খালি নেই। অন্য নাম দিন।",
    } }}</p>
    @endif
    @if($ready)
    <form method="POST" action="{{ route('client.offer.store') }}" class="mt-6 bg-white rounded-2xl shadow p-6 sm:p-8">@csrf
        <input type="hidden" name="domain" value="{{ $domain }}">
        <p class="text-xl font-bold break-all">{{ $domain }}</p>
        <p class="text-sm {{ $checked ? 'text-emerald-700' : 'text-slate-600' }}">{{ $checked ? ($en ? 'You can order this name' : 'এই নামটা অর্ডার করা যাবে') : ($en ? 'After you order, we check that the domain is free and register it. If it is taken, you get your money back.' : 'অর্ডারের পর আমরা ডোমেইনটা খালি আছে কিনা যাচাই করে রেজিস্টার করব। খালি না থাকলে টাকা ফেরত দেওয়া হবে।') }}</p>
        <dl class="mt-5 divide-y border-y">
            <div class="flex justify-between gap-4 py-3"><dt>{{ $en ? '.com domain, 1 year' : '.com ডোমেইন, ১ বছর' }}</dt><dd>{{ $money($offer->tld->register_price) }}</dd></div>
            <div class="flex justify-between gap-4 py-3"><dt>{{ $offer->product->name }}, {{ $en ? '1 year' : '১ বছর' }}</dt><dd>{{ $money($offer->product->price_yearly) }}</dd></div>
            <div class="flex justify-between gap-4 py-3 text-emerald-700"><dt>{{ $en ? 'Offer discount' : 'অফারের ছাড়' }}</dt><dd>-{{ $money($offer->saving()) }}</dd></div>
            <div class="flex justify-between gap-4 py-3 text-xl font-bold"><dt>{{ $en ? 'Total' : 'মোট' }}</dt><dd>{{ $money($offer->price) }}</dd></div>
        </dl>
        <p class="mt-4 text-sm text-slate-600">{{ $en ? 'From the second year, both renew at the regular price, now '.$money($offer->renewPrice()).' a year.' : 'দ্বিতীয় বছর থেকে দুটোই রেগুলার দামে রিনিউ হবে, এখন বছরে '.$money($offer->renewPrice()).'।' }}</p>
        <button class="mt-5 w-full bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-3 text-lg font-semibold">{{ $en ? 'Log In or Register to Order' : 'অর্ডার কনফার্ম ও ইনভয়েস তৈরি' }}</button>
    </form>
    @endif
</div>
@endsection
