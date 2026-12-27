@extends('layouts.app')
@section('title', \App\Services\WebsiteContent::PAGES[$slug]['title'])
@php($phone = \App\Models\Setting::get('company_phone'))
@php($email = \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email'))
@section('content')
<section class="bg-[#16a6da] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 pt-10 lg:pt-14 grid md:grid-cols-2 gap-8 items-end">
        <div class="self-center md:pb-14">
            <a href="{{ route('home') }}#services" class="font-semibold hover:underline">← All services</a>
            <h1 class="mt-3 text-4xl sm:text-5xl font-bold !leading-tight">{{ $service['title'] }}</h1>
            <p class="mt-3 text-xl font-medium">{{ $service['text'] }}</p>
        </div>
        <div class="md:pb-14 pb-10">@include('partials.service-picture', ['photoClass' => 'rounded-3xl'])</div>
    </div>
</section>
<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16 grid md:grid-cols-2 gap-10">
        <div>
            <h2 class="text-3xl font-bold">What We Do</h2>
            <ul class="mt-5 space-y-4 text-lg">
                @foreach($service['points'] as $point)
                <li class="flex gap-3"><svg class="shrink-0 mt-0.5 w-6 h-6" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="10" fill="#0f8a4b"/><path d="M5.500 10.500l3 3 6-7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ $point }}</li>
                @endforeach
            </ul>
        </div>
        <div class="bg-[#ffe3b8] text-slate-950 rounded-3xl p-6 sm:p-8 self-start">
            <h2 class="text-3xl font-bold !leading-snug">Tell us what you need</h2>
            <p class="mt-2 text-lg">Share the details and we will get back to you with a price and timeline.</p>
            <div class="mt-6 flex flex-wrap gap-3 font-bold">
                @if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">Call {{ $phone }}</a>@endif
                @if($email)<a href="mailto:{{ $email }}?subject={{ rawurlencode($service['title']) }}" class="bg-white hover:bg-slate-100 rounded-full px-6 py-3">Email Us</a>@endif
            </div>
        </div>
    </div>
</section>
@if($products->isNotEmpty())
<section class="bg-[#e6f5fb]">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16">
        <h2 class="mb-7 text-3xl font-bold">Packages</h2>
        @include('partials.product-grid')
    </div>
</section>
@endif
<section class="{{ $products->isNotEmpty() ? 'bg-white' : 'bg-[#e6f5fb]' }}">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16">@include('partials.website-content', ['page' => $slug])</div>
</section>
@endsection
