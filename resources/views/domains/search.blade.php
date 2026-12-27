@extends('layouts.app')
@section('title', ($seo ?? null) ? \App\Services\WebsiteContent::PAGES['domain']['title'] : (auth()->guest() ? 'Search Domain' : 'ডোমেইন খুঁজুন'))
@php($en = auth()->guest())
@section('content')
@php($m = fn ($v) => \App\Services\Billing::money($v))
<div class="max-w-3xl mx-auto">
    <h1 class="text-3xl font-bold text-center">{{ $en ? \App\Services\WebsiteContent::PAGES['domain']['h1'] : 'আপনার পছন্দের ডোমেইন খুঁজুন' }}</h1>
    <form method="GET" action="{{ route('domains.search') }}" class="mt-6 flex gap-2">
        <input name="q" value="{{ $query }}" placeholder="yourbusiness.com" autofocus class="flex-1 border rounded-xl px-4 py-3 text-lg">
        <button class="bg-indigo-600 text-white rounded-xl px-6 font-semibold">{{ $en ? 'Search' : 'খুঁজুন' }}</button>
    </form>
    @if($tlds->isNotEmpty())
        <div class="flex flex-wrap gap-2 justify-center mt-4 text-sm">
            @foreach($tlds as $t)<span class="bg-white rounded-full px-3 py-1 shadow-sm">.{{ $t->tld }} <b>{{ $m($t->register_price) }}</b></span>@endforeach
        </div>
    @endif

    @if($query !== '' && ! $results)
        <p class="mt-8 text-center text-rose-600">{{ $en ? 'Enter a valid domain name (letters, numbers and hyphens only).' : 'সঠিক ডোমেইন নাম লিখুন (শুধু ইংরেজি অক্ষর, সংখ্যা আর হাইফেন)।' }}</p>
    @endif

    @if($results)
    @if($hasCoupons)
        <div class="mt-6 flex items-center gap-2 text-sm"><label for="coupon-code" class="text-slate-600">{{ $en ? 'Coupon code (if any):' : 'কুপন কোড (থাকলে):' }}</label><input id="coupon-code" class="border rounded-lg px-3 py-1.5 uppercase" oninput="document.querySelectorAll('.coupon-field').forEach(f => f.value = this.value)"></div>
    @endif
    <div class="bg-white rounded-xl shadow mt-4 divide-y">
        @foreach($results as $r)
            <div class="flex flex-wrap items-center gap-3 p-4">
                <div class="flex-1 font-semibold text-lg">{{ $r['domain'] }}</div>
                @if($r['available'] === false)
                    <span class="text-rose-600 text-sm">{{ $en ? 'Already registered' : 'ইতিমধ্যে রেজিস্টার করা' }}</span>
                @else
                    @if($r['available'] === true)<span class="text-emerald-600 text-sm">{{ $en ? '✓ Available' : '✓ পাওয়া যাচ্ছে' }}</span>@endif
                    <span class="font-semibold">{{ $m($r['price']->register_price) }}/{{ $en ? 'year' : 'বছর' }}</span>
                    <form method="POST" action="{{ route('client.domains.order') }}" class="flex gap-2">@csrf
                        <input type="hidden" name="domain" value="{{ $r['domain'] }}"><input type="hidden" name="coupon" class="coupon-field">
                        <select name="years" class="border rounded-lg px-2 py-1.5 text-sm">@for($y = 1; $y <= 5; $y++)<option value="{{ $y }}">{{ $y }} {{ $en ? Str::plural('year', $y) : 'বছর' }}</option>@endfor</select>
                        <button class="bg-emerald-600 text-white rounded-lg px-4 py-1.5 text-sm font-semibold">{{ $en ? 'Order' : 'অর্ডার' }}</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    @unless($checked)<p class="text-xs text-slate-500 mt-3">{{ $en ? 'After you order, we check that the domain is free and register it. If it is taken, you get your money back.' : 'অর্ডারের পর আমরা ডোমেইনটা খালি আছে কিনা যাচাই করে রেজিস্টার করব। খালি না থাকলে টাকা ফেরত দেওয়া হবে।' }}</p>@endunless
    @endif
</div>
@if($seo ?? null)
<div class="mt-14 bg-white rounded-2xl shadow p-6 sm:p-10">@include('partials.website-content', ['page' => 'domain'])</div>
@endif
@endsection
