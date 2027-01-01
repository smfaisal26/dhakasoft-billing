@extends('layouts.app')
@section('title', \App\Services\NewYearOffer::TITLE.': .com Domain + Hosting')
@php($phone = \App\Models\Setting::get('company_phone'))
@php($payments = \App\Http\Controllers\HomeController::paymentMethods())
@section('content')
@if(! $offer)
<section class="bg-[#16a6da] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-16 lg:py-24">
        <h1 class="text-4xl sm:text-5xl font-bold !leading-tight">This offer is not running now</h1>
        <p class="mt-3 text-xl font-medium">You can still order a domain and hosting at our regular prices.</p>
        <div class="mt-7 flex flex-wrap gap-3 font-bold">
            <a href="{{ route('packages', 'hosting') }}" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">See Hosting</a>
            <a href="{{ route('domains.search') }}" class="bg-white hover:bg-slate-100 rounded-full px-6 py-3">Search a Domain</a>
        </div>
    </div>
</section>
@else
@php($money = fn ($value): string => $offer::money($value))
@php($lastDay = $offer->endsAt->format('j F Y'))
<section class="bg-slate-950 text-white">
    <div class="max-w-7xl mx-auto px-4 py-10 lg:py-20 grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
        <div class="min-w-0">
            <h1 class="text-4xl sm:text-5xl font-bold !leading-[1.2] [text-wrap:balance]">Start 2027 with your own website address</h1>
            <p class="mt-4 text-xl text-slate-300 max-w-lg">A new .com domain and 1 year of hosting, together for {{ $money($offer->price) }}.</p>
            <form method="GET" action="{{ route('offer.order') }}" class="mt-7 max-w-xl bg-white rounded-xl p-2 flex flex-wrap sm:flex-nowrap gap-2 text-slate-950">
                <label for="offer-domain" class="sr-only">The .com name you want</label>
                <input id="offer-domain" name="domain" required maxlength="190" autocapitalize="none" autocomplete="off" spellcheck="false" placeholder="yourbusiness.com" class="w-full sm:w-auto sm:flex-1 min-w-0 rounded-lg px-3 py-3 text-lg">
                <button class="w-full sm:w-auto bg-[#fb7a00] hover:bg-[#ff9430] rounded-lg px-6 py-3 font-bold">Check and Order</button>
            </form>
            <p class="mt-4 text-slate-300">Order by {{ $lastDay }}.{{ $payments ? ' Pay with '.collect($payments)->join(', ', ' or ').'.' : '' }}</p>
        </div>
        <div class="bg-[#ffe3b8] text-slate-950 rounded-3xl p-6 sm:p-10 min-w-0">
            <p class="text-xl font-bold">{{ $offer::TITLE }}</p>
            <p class="mt-2 text-[5rem] sm:text-[8rem] font-bold !leading-none tracking-tight">{{ $money($offer->price) }}</p>
            <p class="mt-4 text-xl"><span class="sr-only">Regular price </span><s>{{ $money($offer->regularPrice()) }}</s> <b class="ml-2">You save {{ $money($offer->saving()) }}</b></p>
            <dl id="countdown" data-ends="{{ $offer->endsAt->toIso8601String() }}" class="mt-7 grid grid-cols-4 gap-2 sm:gap-3 text-center" hidden>
                @foreach(['Days', 'Hours', 'Minutes', 'Seconds'] as $unit)
                <div class="bg-white rounded-xl py-3 flex flex-col-reverse"><dt class="text-sm">{{ $unit }}</dt><dd class="text-3xl font-bold tabular-nums">0</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
</section>

<section class="bg-white text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-20 grid lg:grid-cols-2 gap-12 lg:gap-16">
        <div>
            <h2 class="text-3xl font-bold">What You Get</h2>
            <ul class="mt-6 space-y-4 text-lg">
                @foreach(['A new .com domain for 1 year', $offer->product->name.' for 1 year', ...array_map(fn (array $row): string => implode(': ', array_filter($row, 'filled')), $offer->product->descriptionRows())] as $item)
                <li class="flex gap-3"><svg class="shrink-0 mt-0.5 w-6 h-6" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="10" fill="#0f8a4b"/><path d="M5.500 10.500l3 3 6-7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="text-3xl font-bold">What You Pay</h2>
            <table class="mt-6 w-full text-lg">
                <thead><tr class="border-b-2 border-slate-950 text-left"><th class="py-3 pr-2 font-bold"><span class="sr-only">Item</span></th><th class="py-3 px-2 text-right font-bold">First year</th><th class="py-3 pl-2 text-right font-bold">Each year after</th></tr></thead>
                <tbody>
                    <tr class="border-b border-slate-300"><th class="py-3 pr-2 text-left font-normal">.com domain</th><td class="py-3 px-2 text-right"><s>{{ $money($offer->tld->register_price) }}</s></td><td class="py-3 pl-2 text-right">{{ $money($offer->tld->renew_price) }}</td></tr>
                    <tr class="border-b border-slate-300"><th class="py-3 pr-2 text-left font-normal">Hosting</th><td class="py-3 px-2 text-right"><s>{{ $money($offer->product->price_yearly) }}</s></td><td class="py-3 pl-2 text-right">{{ $money($offer->product->price_yearly) }}</td></tr>
                    <tr class="text-xl font-bold"><th class="py-4 pr-2 text-left">Total</th><td class="py-4 px-2 text-right">{{ $money($offer->price) }}</td><td class="py-4 pl-2 text-right">{{ $money($offer->renewPrice()) }}</td></tr>
                </tbody>
            </table>
            <p class="text-slate-700">The offer price is for the first year only. Renewals are at the regular price, shown here as it is today.</p>
        </div>
    </div>
</section>

<section class="bg-[#e6f5fb] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-20 grid lg:grid-cols-2 gap-12 lg:gap-16">
        <div>
            <h2 class="text-3xl font-bold">How to Order</h2>
            <ol class="mt-6 space-y-4 text-lg list-decimal pl-6 marker:font-bold">
                <li>Type the .com name you want and check that it is free.</li>
                <li>Log in, or create an account.</li>
                <li>Pay the invoice. We then register the domain and set up your hosting.</li>
            </ol>
        </div>
        <div>
            <h2 class="text-3xl font-bold">Good to Know</h2>
            <ul class="mt-6 space-y-4 text-lg list-disc pl-6">
                <li>The offer is for new .com domains. It does not cover transfers, renewals or other extensions.</li>
                <li>The domain and the hosting come together and cannot be split.</li>
                <li>Coupons cannot be used with this offer.</li>
            </ul>
            @if($phone)<p class="mt-7 text-lg">Questions? <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="font-bold underline">Call {{ $phone }}</a></p>@endif
        </div>
    </div>
</section>
<script>
(() => {
    const box = document.getElementById('countdown');
    const ends = new Date(box.dataset.ends).getTime();
    const cells = box.querySelectorAll('dd');
    const tick = () => {
        const left = Math.max(0, Math.floor((ends - Date.now()) / 1000));
        [Math.floor(left / 86400), Math.floor(left / 3600) % 24, Math.floor(left / 60) % 60, left % 60].forEach((value, i) => { cells[i].textContent = value; });
        if (left === 0) { clearInterval(timer); }
    };
    const timer = setInterval(tick, 1000);
    tick();
    box.hidden = false;
})();
</script>
@endif
@endsection
