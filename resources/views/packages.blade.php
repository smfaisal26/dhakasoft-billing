@extends('layouts.app')
@section('title', $title)
@php($en = auth()->guest())
@section('content')
@include('partials.offer-banner', ['rounded' => true])
<div class="text-center mb-10">
    <h1 class="text-3xl font-bold">{{ $heading }}</h1>
    @unless(config('app.sms_only'))<p class="mt-2 text-sm"><a href="{{ route('home') }}" class="text-indigo-600 hover:underline">{{ $en ? '← All services' : '← সব সার্ভিস দেখুন' }}</a></p>@endunless
</div>
@if($products->isEmpty())
<p class="text-center text-slate-500">{{ $en ? 'No packages yet.' : 'এখনো কোনো প্যাকেজ নেই।' }}</p>
@else
@include('partials.product-grid')
@endif
@if($seo ?? null)
<div class="mt-14 bg-white rounded-2xl shadow p-6 sm:p-10">@include('partials.website-content', ['page' => $section])</div>
@endif
@endsection
