@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="text-center mb-10">
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-2 text-sm"><a href="{{ route('home') }}" class="text-indigo-600 hover:underline">← সব সার্ভিস দেখুন</a></p>
</div>
@if($products->isEmpty())
<p class="text-center text-slate-500">এখনো কোনো প্যাকেজ নেই।</p>
@else
@include('partials.product-grid')
@endif
@endsection
