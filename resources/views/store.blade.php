@extends('layouts.app')
@section('title', 'হোস্টিং প্ল্যান')
@section('content')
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
@if($products->isEmpty() && $packs->isEmpty())<p class="text-slate-500">এখনো কোনো প্রোডাক্ট নেই।</p>@endif
<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($products as $p)
        <div class="bg-white rounded-2xl shadow p-6 flex flex-col">
            <span class="text-xs uppercase tracking-wide text-indigo-600 font-semibold">{{ $p->typeLabel() }}</span>
            <h2 class="text-xl font-bold mt-1">{{ $p->name }}</h2>
            <div class="mt-3">
                @if($p->price_monthly !== null)<div class="text-3xl font-bold">{{ \App\Services\Billing::money($p->price_monthly) }}<span class="text-base font-normal text-slate-500">/মাস</span></div>@endif
                @if($p->price_yearly !== null)<div class="text-slate-600 {{ $p->price_monthly === null ? 'text-3xl font-bold text-slate-800' : '' }}">{{ \App\Services\Billing::money($p->price_yearly) }}<span class="text-base font-normal text-slate-500">/বছর</span></div>@endif
            </div>
            <div class="text-sm text-slate-600 mt-4 whitespace-pre-line flex-1">{{ $p->description }}</div>
            <a href="{{ route('client.order', $p) }}" class="mt-6 text-center bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 font-semibold">অর্ডার করুন</a>
        </div>
    @endforeach
</div>
@if($packs->isNotEmpty())
<h2 class="text-2xl font-bold text-center {{ $products->isNotEmpty() ? 'mt-14' : '' }} mb-6">Bulk SMS প্যাকেজ</h2>
<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($packs as $pack)@include('partials.sms-pack', ['pack' => $pack])@endforeach
</div>
@endif
@endsection
