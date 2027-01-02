{{-- The written part of a public page: $page is a key of WebsiteContent::PAGES. --}}
@php($content = \App\Services\WebsiteContent::PAGES[$page])
@php($payments = in_array($page, ['home', 'domain', 'hosting', 'bulk-sms'], true) ? \App\Http\Controllers\HomeController::paymentMethods() : [])
@php($questions = [...$content['faq'], ...($payments ? [['How can I pay?', 'You can pay with '.collect($payments)->join(', ', ' or ').'. The payment steps are shown on your invoice.']] : [])])
<div class="text-slate-950">
    <h2 class="text-3xl font-bold !leading-snug max-w-3xl [text-wrap:balance]">{{ $content['heading'] }}</h2>
    <div class="mt-4 space-y-4 max-w-3xl text-lg text-slate-700">
        @foreach($content['intro'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    </div>
    <div class="mt-9 grid {{ count($content['sections']) === 3 ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-x-10 gap-y-7">
        @foreach($content['sections'] as [$heading, $text])
        <div>
            <h3 class="text-xl font-bold">{{ $heading }}</h3>
            <p class="mt-1 text-[17px] text-slate-700">{{ $text }}</p>
        </div>
        @endforeach
    </div>
    <h2 class="mt-12 text-3xl font-bold">Common Questions</h2>
    <div class="mt-4 max-w-3xl divide-y divide-slate-300 border-y border-slate-300">
        @foreach($questions as [$question, $answer])
        <details class="group">
            <summary class="flex items-center justify-between gap-4 py-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden"><h3 class="text-lg font-bold">{{ $question }}</h3><span class="text-2xl leading-none transition-transform group-open:rotate-45" aria-hidden="true">+</span></summary>
            <p class="pb-5 text-[17px] text-slate-700">{{ $answer }}</p>
        </details>
        @endforeach
    </div>
    @if(($content['related'] ?? []) && ! config('app.sms_only'))
    <h2 class="mt-12 text-2xl font-bold">Related Services</h2>
    <ul class="mt-4 flex flex-wrap gap-3">
        @foreach($content['related'] as $related)
        @php($service = \App\Http\Controllers\HomeController::SERVICES[$related])
        <li><a href="{{ isset($service['route']) ? route(...$service['route']) : route('services.show', $related) }}" class="inline-block bg-slate-950 hover:bg-[#0b7ba6] text-white rounded-full px-5 py-2.5 font-bold">{{ $service['title'] }}</a></li>
        @endforeach
    </ul>
    @endif
</div>
