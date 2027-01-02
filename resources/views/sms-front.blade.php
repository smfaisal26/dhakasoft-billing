@extends('layouts.app')
@section('title', \App\Services\WebsiteContent::PAGES['bulk-sms']['title'])
@php($example = route('sms.link').'?apikey=YOUR_API_KEY&sender=YOUR_SENDER_ID&msisdn=01XXXXXXXXX&smstext=Your+order+is+confirmed')
@section('content')
<section class="bg-[#16a6da] text-slate-950 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 pt-10 lg:pt-16 grid lg:grid-cols-2 gap-10 lg:gap-12 items-end">
        <div class="lg:pb-20 self-center min-w-0">
            <h1 class="text-4xl sm:text-5xl font-bold !leading-[1.25] [text-wrap:balance]">Bulk SMS for Your Business</h1>
            <p class="mt-4 text-lg font-medium max-w-lg">Send offers, notices and reminders to many customers at once, from an online panel or your own software.{{ $payments ? ' Pay with '.collect($payments)->join(', ', ' or ').'.' : '' }}</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#packages" class="bg-slate-950 hover:bg-slate-800 text-white rounded-lg px-6 py-3 font-semibold">See Packages</a>
                @guest<a href="{{ route('register') }}" class="bg-white hover:bg-slate-100 rounded-lg px-6 py-3 font-semibold">Create an Account</a>@endguest
            </div>
        </div>
        @include('partials.front-picture')
    </div>
</section>

<section id="packages" class="bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">
        <h2 class="text-3xl sm:text-4xl font-bold text-center mb-9">SMS Packages</h2>
        @if($products->isEmpty())
        <p class="text-center text-slate-500">No packages yet.</p>
        @else
        @include('partials.product-grid')
        @endif
    </div>
</section>

<section id="features" class="bg-[#e6f5fb] scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">@include('partials.website-content', ['page' => 'bulk-sms'])</div>
</section>

<section id="api" class="bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20 text-slate-950">
        <h2 class="text-3xl font-bold">SMS API</h2>
        <p class="mt-4 max-w-3xl text-lg text-slate-700">One link sends an SMS from your website or software. It works with GET and POST. Register, then make your API key in the panel.</p>
        <pre class="mt-6 bg-slate-950 text-slate-100 rounded-2xl p-5 text-sm whitespace-pre-wrap break-all">{{ $example }}</pre>
    </div>
</section>
@endsection
