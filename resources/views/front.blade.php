@extends('layouts.app')
@section('title', 'ডোমেইন, হোস্টিং ও Bulk SMS')
@php($money = fn ($value): string => preg_replace('/\.00$/', '', \App\Services\Billing::money($value)))
@php($phone = \App\Models\Setting::get('company_phone'))
@php($email = \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email'))
@section('content')
<section class="bg-[#16a6da] text-slate-950 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 pt-10 lg:pt-16 grid lg:grid-cols-2 gap-10 lg:gap-12 items-end">
        <div class="lg:pb-20 self-center min-w-0">
            <h1 class="text-4xl sm:text-5xl font-bold !leading-[1.25] [text-wrap:balance]">আপনার ব্যবসাকে অনলাইনে আনুন</h1>
            <p class="mt-4 text-lg font-medium max-w-lg">ডোমেইন, হোস্টিং, ওয়েবসাইট আর Bulk SMS, সব এক জায়গায়।{{ $payments ? ' পেমেন্ট করুন '.collect($payments)->join(', ', ' ও ').' দিয়ে।' : '' }}</p>
            <form method="GET" action="{{ route('domains.search') }}" class="mt-7 max-w-xl bg-white rounded-xl p-2 flex gap-2">
                <label for="front-domain" class="sr-only">ডোমেইনের নাম</label>
                <input id="front-domain" name="q" required placeholder="yourbusiness.com" class="flex-1 min-w-0 rounded-lg px-3 py-3 text-lg">
                <button class="bg-slate-950 hover:bg-slate-800 text-white rounded-lg px-5 font-semibold">ডোমেইন খুঁজুন</button>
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

<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">
        <h2 class="text-3xl font-bold">আমাদের সার্ভিস</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-10">
            @foreach($services as $service)
            <a href="{{ $service['url'] }}" class="group flex flex-col border-t-2 border-slate-950 pt-5">
                <svg class="w-10 h-10 text-indigo-600" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $service['icon'] }}"/></svg>
                <h3 class="mt-4 text-xl font-bold">{{ $service['title'] }}</h3>
                <p class="mt-1 text-slate-600 flex-1">{{ $service['text'] }}</p>
                <span class="mt-4 font-semibold text-indigo-700 group-hover:underline">{{ $service['price'] ?? 'বিস্তারিত জানুন' }} →</span>
            </a>
            @endforeach
        </div>
    </div>
</section>

@php($packageCount = $sections->sum(fn (array $section): int => $section['products']->count()))
@php($sideBySide = $packageCount <= 3)
@if($sections->isNotEmpty())
<style>
    /* Three packages or fewer share one row instead of leaving most of each row empty. */
    @media (min-width: 1024px) {
        [data-side-by-side] { grid-template-columns: repeat({{ $packageCount }}, minmax(0, 1fr)); }
        [data-side-by-side] > section { grid-column: span var(--span); }
        [data-side-by-side] > section > .grid { flex: 1; grid-template-columns: repeat(var(--span), minmax(0, 1fr)); }
    }
</style>
<div id="packages" class="bg-[#e6f5fb] scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20 grid gap-x-6 gap-y-16" @if($sideBySide) data-side-by-side @endif>
        @foreach($sections as $section)
        <section class="flex flex-col min-w-0" style="--span: {{ $section['products']->count() }}">
            <div class="mb-7 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h2 class="text-3xl font-bold">{{ $section['title'] }}</h2>
                @if($section['url'])<a href="{{ $section['url'] }}" class="font-semibold text-indigo-700 hover:underline">সব প্যাকেজ দেখুন →</a>@endif
            </div>
            @include('partials.product-grid', ['products' => $section['products']])
        </section>
        @endforeach
    </div>
</div>
@endif

<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20">
        <h2 class="text-3xl font-bold">যেভাবে শুরু করবেন</h2>
        <ol class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
            @foreach([['প্যাকেজ বাছুন', 'ডোমেইন, হোস্টিং বা SMS প্যাকেজ থেকে যেটা দরকার সেটা নিন।'], ['অ্যাকাউন্ট খুলুন', 'নাম, ইমেইল আর ফোন নম্বর দিয়ে রেজিস্টার করুন।'], ['পেমেন্ট করুন', 'ইনভয়েস পেজ থেকেই পেমেন্ট করে তথ্য জমা দিন।'], ['ব্যবহার শুরু করুন', 'পেমেন্ট যাচাই হলেই সার্ভিস চালু হবে।']] as [$step, $text])
            <li class="flex gap-4">
                <span class="shrink-0 w-11 h-11 rounded-full bg-[#fb7a00] text-slate-950 text-xl font-bold grid place-items-center" aria-hidden="true">{{ ['১', '২', '৩', '৪'][$loop->index] }}</span>
                <div><h3 class="text-xl font-bold">{{ $step }}</h3><p class="mt-1 text-slate-600">{{ $text }}</p></div>
            </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="bg-slate-950 text-white">
    <div class="max-w-7xl mx-auto px-4 py-14 lg:py-20 grid lg:grid-cols-[2fr_3fr] gap-10">
        <div>
            <h2 class="text-3xl font-bold !leading-snug">সবকিছু দেখুন নিজের ক্লায়েন্ট প্যানেলে</h2>
            <a href="{{ auth()->check() ? route('client.dashboard') : route('register') }}" class="mt-6 inline-block bg-[#16a6da] hover:bg-[#4bbde4] text-slate-950 rounded-lg px-6 py-3 font-bold">{{ auth()->check() ? 'প্যানেলে যান' : 'অ্যাকাউন্ট খুলুন' }}</a>
        </div>
        <dl class="grid sm:grid-cols-2 gap-x-10 gap-y-7">
            @foreach(['ইনভয়েস ও মানি রিসিট' => 'সব ইনভয়েস এক জায়গায়, পেমেন্টের পর মানি রিসিট ডাউনলোড।', 'হোস্টিং ও ডোমেইন' => 'কোন সার্ভিস কবে রিনিউ হবে দেখুন, ডোমেইনের নেমসার্ভার বদলান।', 'SMS পাঠানো ও রিপোর্ট' => 'কন্টাক্ট গ্রুপ, টেমপ্লেট, ক্যাম্পেইন রিপোর্ট আর ডেভেলপার API।', 'সাপোর্ট টিকেট' => 'সমস্যা হলে প্যানেল থেকেই টিকেট খুলে উত্তর পান।'] as $feature => $text)
            <div><dt class="text-xl font-bold">{{ $feature }}</dt><dd class="mt-1 text-slate-300">{{ $text }}</dd></div>
            @endforeach
        </dl>
    </div>
</section>

<section id="contact" class="bg-[#16a6da] text-slate-950 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16 flex flex-wrap items-center justify-between gap-6">
        <div><h2 class="text-3xl font-bold">কোনটা লাগবে বুঝতে পারছেন না?</h2><p class="mt-1 text-lg font-medium">আমাদের জানান, আপনার কাজের জন্য ঠিক প্যাকেজটা বেছে দেব।</p></div>
        <div class="flex flex-wrap gap-3 font-bold">
            @if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="bg-slate-950 hover:bg-slate-800 text-white rounded-lg px-6 py-3">কল করুন {{ $phone }}</a>@endif
            @if($email)<a href="mailto:{{ $email }}" class="bg-white hover:bg-slate-100 rounded-lg px-6 py-3">ইমেইল করুন</a>@endif
        </div>
    </div>
</section>
@endsection
