{{-- Leads to the New Year offer while it runs. Clients see it in Bangla, like the rest of their pages. --}}
@if($offer)
@php($en = ($front ?? false) || auth()->guest())
<a href="{{ route('offer') }}" class="group block bg-[#fb7a00] text-slate-950 {{ ($rounded ?? false) ? 'rounded-2xl mb-8' : '' }}">
    <span class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-center text-lg">
        <span>@if($en)<b>New Year Offer:</b> .com domain + 1 year hosting for <b>{{ $offer::money($offer->price) }}</b>, until {{ $offer->endsAt->format('j F') }}@else<b>নিউ ইয়ার অফার:</b> .com ডোমেইন + ১ বছরের হোস্টিং মাত্র <b>{{ $offer::money($offer->price) }}</b>, চলবে {{ $offer->endsAt->locale('bn')->translatedFormat('j F') }} পর্যন্ত@endif</span>
        <span class="bg-slate-950 group-hover:bg-slate-800 text-white rounded-full px-5 py-1.5 text-base font-bold">{{ $en ? 'Get the Offer' : 'অফারটি নিন' }}</span>
    </span>
</a>
@endif
