@extends('layouts.app')
@section('title', 'হোস্টিং প্ল্যান')
@section('content')
@include('partials.offer-banner', ['rounded' => true])
<div class="text-center mb-10">
    <h1 class="text-3xl font-bold">আপনার জন্য সেরা প্ল্যান বেছে নিন</h1>
    <p class="text-slate-500 mt-2">দ্রুত, নিরাপদ, আর bKash ও নগদে পেমেন্টের সুবিধা</p>
    @if(! auth()->check() || auth()->user()->hasMenu('domain_search'))
    <form method="GET" action="{{ route('domains.search') }}" class="mt-6 max-w-xl mx-auto flex gap-2">
        <input name="q" placeholder="ডোমেইন খুঁজুন, যেমন yourbusiness.com" class="flex-1 border rounded-xl px-4 py-3">
        <button class="bg-indigo-600 text-white rounded-xl px-5 font-semibold">খুঁজুন</button>
    </form>
    @endif
</div>
@forelse($sections as $section)
<div class="{{ $loop->first ? '' : 'mt-14' }} mb-6 text-center">
    @if($section['url'])
    <a href="{{ $section['url'] }}" class="group inline-block">
        <h2 class="text-2xl font-bold group-hover:text-indigo-700">{{ $section['title'] }}</h2>
        <span class="text-sm font-semibold text-indigo-600 group-hover:underline">সব প্যাকেজ দেখুন →</span>
    </a>
    @else
    <h2 class="text-2xl font-bold">{{ $section['title'] }}</h2>
    @endif
</div>
@include('partials.product-grid', ['products' => $section['products']])
@empty
<p class="text-slate-500">এখনো কোনো প্রোডাক্ট নেই।</p>
@endforelse
@endsection
