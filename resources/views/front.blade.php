@extends('layouts.app')
@section('title', \App\Services\WebsiteContent::PAGES['home']['title'])
@php($money = fn ($value): string => preg_replace('/\.00$/', '', \App\Services\Billing::money($value)))
@section('content')
@include('partials.offer-banner')
<section class="bg-[#16a6da] text-slate-950 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 pt-10 lg:pt-16 grid lg:grid-cols-2 gap-10 lg:gap-12 items-end">
        <div class="lg:pb-20 self-center min-w-0">
            <h1 class="text-4xl sm:text-5xl font-bold !leading-[1.25] [text-wrap:balance]">Bring Your Business Online</h1>
            <p class="mt-4 text-lg font-medium max-w-lg">Domains, hosting, websites and bulk SMS, all in one place.{{ $payments ? ' Pay with '.collect($payments)->join(', ', ' or ').'.' : '' }}</p>
            <form method="GET" action="{{ route('domains.search') }}" class="mt-7 max-w-xl bg-white rounded-xl p-2 flex gap-2">
                <label for="front-domain" class="sr-only">Domain name</label>
                <input id="front-domain" name="q" required placeholder="yourbusiness.com" class="flex-1 min-w-0 rounded-lg px-3 py-3 text-lg">
                <button class="bg-slate-950 hover:bg-slate-800 text-white rounded-lg px-5 font-semibold">Search Domain</button>
            </form>
            @if($tlds->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-1 max-w-xl">
                @foreach($tlds->take(5) as $tld)<li><b>.{{ $tld->tld }}</b> {{ $money($tld->register_price) }}</li>@endforeach
            </ul>
            @endif
        </div>
        @include('partials.front-picture')
    </div>
</section>

<section id="services" class="bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">
        <h2 class="text-3xl sm:text-4xl font-bold text-center">Our Services</h2>
        <div class="mt-9 grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
            @foreach($services as $slug => $service)
            <a href="{{ isset($service['route']) ? route(...$service['route']) : route('services.show', $slug) }}" class="group bg-[#eef8fc] rounded-2xl sm:rounded-3xl overflow-hidden flex flex-col min-w-0 {{ $loop->last ? 'max-lg:col-span-2' : '' }}">
                @include('partials.service-picture', ['lazy' => true, 'sizes' => $loop->last ? '(min-width: 1280px) 395px, (min-width: 1024px) 33vw, 100vw' : '(min-width: 1280px) 395px, (min-width: 1024px) 33vw, 50vw'])
                <span class="flex-1 p-4 sm:p-6 flex flex-col items-start text-slate-950">
                    <span class="text-lg sm:text-2xl font-bold leading-snug">{{ $service['title'] }}</span>
                    <span class="hidden sm:block mt-1 text-[17px] text-slate-700">{{ $service['text'] }}</span>
                    <span class="mt-auto pt-4"><span class="inline-block bg-slate-950 group-hover:bg-[#0b7ba6] text-white rounded-full px-4 sm:px-6 py-2 sm:py-2.5 font-bold">See More</span></span>
                </span>
            </a>
            @endforeach
        </div>
    </div>
</section>

<section class="bg-[#e6f5fb]">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">@include('partials.website-content', ['page' => 'home'])</div>
</section>

@if($clientLogos)
<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">
        <h2 class="text-3xl sm:text-4xl font-bold text-center text-slate-950">Some of Our Clients</h2>
        <ul class="mt-9 flex flex-wrap justify-center gap-3 sm:gap-5">
            @foreach($clientLogos as $logo)
            <li class="w-[calc(50%-.375rem)] sm:w-52 h-28 border border-slate-200 bg-white rounded-2xl p-5 grid place-items-center"><img src="{{ asset('images/clients/'.$logo) }}" alt="{{ \Illuminate\Support\Str::headline(pathinfo($logo, PATHINFO_FILENAME)) }}" loading="lazy" class="max-w-full max-h-[4.5rem] object-contain"></li>
            @endforeach
        </ul>
    </div>
</section>
@endif
@endsection
