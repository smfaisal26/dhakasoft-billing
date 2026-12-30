@extends('layouts.app')
@section('title', $post->title)
@php($phone = \App\Models\Setting::get('company_phone'))
@php($email = \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email'))
@section('content')
@unless($post->isPublished())
<div class="bg-amber-400 text-slate-950 px-4 py-3 text-center" lang="bn">এই পোস্ট এখনো প্রকাশ হয়নি, শুধু অ্যাডমিন দেখতে পাচ্ছেন। <a href="{{ route('admin.posts.edit', $post) }}" class="font-bold underline">এডিট করুন</a></div>
@endunless
<article class="bg-white text-slate-950">
    <div class="max-w-3xl mx-auto px-4 pt-8 lg:pt-12 pb-12 lg:pb-16">
        <a href="{{ route('blog') }}" class="font-semibold text-indigo-700 hover:underline">← All posts</a>
        <h1 class="mt-4 text-3xl sm:text-5xl font-bold !leading-tight [text-wrap:balance]">{{ $post->title }}</h1>
        @if($post->published_at)<p class="mt-3 text-slate-600"><time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->format('j F Y') }}</time></p>@endif
        <img src="{{ asset('images/'.$post->picture) }}" alt="" width="960" height="600" class="mt-7 block w-full aspect-[8/5] object-cover rounded-2xl sm:rounded-3xl">
        <div class="mt-8 text-lg leading-relaxed text-slate-800 break-words [&_p]:mt-5 [&_h2]:mt-10 [&_h2]:text-2xl [&_h2]:sm:text-3xl [&_h2]:font-bold [&_h2]:text-slate-950 [&_h3]:mt-8 [&_h3]:text-xl [&_h3]:font-bold [&_ul]:mt-5 [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:mt-5 [&_ol]:list-decimal [&_ol]:pl-6 [&_li]:mt-2 [&_a]:font-semibold [&_a]:text-indigo-700 [&_a]:underline [&_img]:mt-6 [&_img]:rounded-2xl [&_blockquote]:mt-5 [&_blockquote]:border-l-4 [&_blockquote]:border-[#16a6da] [&_blockquote]:pl-5 [&_table]:mt-5 [&_table]:block [&_table]:overflow-x-auto [&_th]:border [&_th]:border-slate-300 [&_th]:bg-[#eef8fc] [&_th]:px-4 [&_th]:py-2 [&_th]:text-left [&_td]:border [&_td]:border-slate-300 [&_td]:px-4 [&_td]:py-2">{!! $post->html() !!}</div>
        <div class="mt-12 bg-[#ffe3b8] rounded-3xl p-6 sm:p-8">
            <h2 class="text-2xl sm:text-3xl font-bold !leading-snug">Need help with this?</h2>
            <p class="mt-2 text-lg">Tell us what you need and we will get back to you.</p>
            <div class="mt-6 flex flex-wrap gap-3 font-bold">
                @if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">Call {{ $phone }}</a>@endif
                @if($email)<a href="mailto:{{ $email }}?subject={{ rawurlencode($post->title) }}" class="bg-white hover:bg-slate-100 rounded-full px-6 py-3">Email Us</a>@endif
            </div>
        </div>
    </div>
</article>
@if($more->isNotEmpty())
<section class="bg-[#e6f5fb]">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16">
        <h2 class="mb-7 text-3xl font-bold text-slate-950">More Posts</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            @foreach($more as $post)@include('partials.post-card')@endforeach
        </div>
    </div>
</section>
@endif
@endsection
