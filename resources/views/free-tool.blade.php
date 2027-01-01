@extends('layouts.app')
@section('title', $tool['title'])
@section('content')
<section class="bg-[#16a6da] text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-8 lg:py-10">
        <a href="{{ route('free') }}" class="font-semibold hover:underline">← All free tools</a>
        <h1 class="mt-2 text-3xl sm:text-5xl font-bold !leading-tight">{{ $tool['name'] }}</h1>
        <p class="mt-2 text-lg sm:text-xl font-medium">{{ $tool['text'] }}</p>
    </div>
</section>
<section class="bg-[#e6f5fb] text-slate-950">
    <div id="tool" class="max-w-7xl mx-auto px-4 py-8 lg:py-12">
        <noscript><p class="mb-4 font-semibold">Please turn on JavaScript in your browser to use this tool.</p></noscript>
        @include('free.'.$slug)
    </div>
</section>
<section class="bg-white text-slate-950">
    <div class="max-w-7xl mx-auto px-4 py-12 lg:py-16 grid lg:grid-cols-[1fr_1.3fr] gap-12">
        <div>
            <h2 class="text-3xl font-bold">How to Use It</h2>
            <ol class="mt-5 space-y-4 text-lg list-decimal pl-6 marker:font-bold">
                @foreach($tool['steps'] as $step)<li class="pl-2">{{ $step }}</li>@endforeach
            </ol>
            @if($tool['service'] ?? null)
            @php([$related, $question] = $tool['service'])
            @php($service = \App\Http\Controllers\HomeController::SERVICES[$related])
            <div class="mt-9 bg-[#ffe3b8] rounded-2xl p-6">
                <p class="text-xl font-bold">{{ $question }}</p>
                <a href="{{ isset($service['route']) ? route(...$service['route']) : route('services.show', $related) }}" class="mt-4 inline-block bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3 font-bold">See {{ $service['title'] }}</a>
            </div>
            @endif
        </div>
        <div>
            <h2 class="text-3xl font-bold">Common Questions</h2>
            <dl class="mt-5 space-y-6">
                @foreach($tool['faq'] as [$question, $answer])
                <div><dt class="text-lg font-bold">{{ $question }}</dt><dd class="mt-1 text-[17px] text-slate-700">{{ $answer }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
    <div class="max-w-7xl mx-auto px-4 pb-12 lg:pb-16">
        <h2 class="text-2xl font-bold">More Free Tools</h2>
        <div class="mt-5 grid lg:grid-cols-3 gap-4">
            @foreach($others as $slug => $item)@include('partials.free-tool-card')@endforeach
        </div>
    </div>
</section>
@endsection
