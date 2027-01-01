@extends('layouts.app')
@section('title', \App\Services\FreeContent::TITLE)
@php($phone = \App\Models\Setting::get('company_phone'))
@section('content')
<section class="bg-[#16a6da] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-10 lg:py-14">
        <h1 class="text-4xl sm:text-5xl font-bold !leading-tight">{{ \App\Services\FreeContent::TITLE }}</h1>
        <p class="mt-3 text-xl font-medium">Useful tools for your business. No sign-up needed.</p>
    </div>
</section>
<section class="bg-white text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16 space-y-14">
        <div class="grid md:grid-cols-2 gap-4 sm:gap-6">
            @foreach($tools as $slug => $item)@include('partials.free-tool-card')@endforeach
        </div>
        @if(count($services))
        <div>
            <h2 class="text-3xl font-bold">Free Services</h2>
            <ul class="mt-6 grid md:grid-cols-2 gap-4 sm:gap-6">
                @foreach($services as $item)<li class="bg-[#eef8fc] rounded-2xl p-5"><h3 class="text-xl font-bold">{{ $item->title }}</h3><p class="mt-1 text-[17px] text-slate-700">{{ $item->description }}</p></li>@endforeach
            </ul>
            @if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mt-6 inline-block bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3 font-bold">Call {{ $phone }}</a>@endif
        </div>
        @endif
        @if(count($downloads))
        <div>
            <h2 class="text-3xl font-bold">Free Downloads</h2>
            <ul class="mt-6 grid md:grid-cols-2 gap-4 sm:gap-6">
                @foreach($downloads as $item)<li class="bg-[#eef8fc] rounded-2xl p-5"><h3 class="text-xl font-bold">{{ $item->title }}</h3><p class="mt-1 text-[17px] text-slate-700">{{ $item->description }}</p><a href="{{ route('free.download', $item) }}" class="mt-4 inline-block bg-slate-950 hover:bg-slate-800 text-white rounded-full px-5 py-2.5 font-bold">Download <span class="font-normal">({{ $item->fileLabel() }})</span></a></li>@endforeach
            </ul>
        </div>
        @endif
    </div>
</section>
@endsection
