@extends('layouts.app')
@section('title', 'Blog'.($posts->currentPage() > 1 ? ' - Page '.$posts->currentPage() : ''))
@section('content')
<section class="bg-[#16a6da] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-10 lg:py-14">
        <h1 class="text-4xl sm:text-5xl font-bold !leading-tight">Blog</h1>
        <p class="mt-3 text-xl font-medium">Simple guides to help your business grow online.</p>
    </div>
</section>
<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16">
        @if($posts->isEmpty())
        <p class="text-lg text-slate-700">Our first post is coming soon.</p>
        @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            @foreach($posts as $post)@include('partials.post-card')@endforeach
        </div>
        @endif
        @if($posts->hasPages())
        <nav aria-label="Pages" class="mt-10 flex justify-between gap-4 font-bold">
            <span>@if($posts->previousPageUrl())<a href="{{ $posts->currentPage() === 2 ? route('blog') : $posts->previousPageUrl() }}" class="hover:underline">← Newer posts</a>@endif</span>
            @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" class="hover:underline">Older posts →</a>@endif
        </nav>
        @endif
    </div>
</section>
@endsection
