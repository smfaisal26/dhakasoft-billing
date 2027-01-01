@extends('layouts.app')
@section('title', 'নিউ ইয়ার অফার')
@section('content')
@php($money = fn ($value): string => \App\Services\NewYearOffer::money($value))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-2"><h1 class="text-2xl font-bold">নিউ ইয়ার অফার</h1><a href="{{ \App\Services\WebsiteSeo::offerUrl() }}" target="_blank" class="text-indigo-600 text-sm">ওয়েবসাইটে দেখুন ↗</a></div>
    <p class="mb-6 text-sm"><span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $offer ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $offer ? 'ওয়েবসাইটে চালু' : 'এখন বন্ধ' }}</span></p>
    <form method="POST" action="{{ route('admin.offer.update') }}" class="space-y-4">@csrf
        <div><label for="offer_product_id" class="block text-sm mb-1">হোস্টিং প্যাকেজ (১ বছর)</label><select id="offer_product_id" name="offer_product_id" required class="w-full border rounded-lg px-3 py-2">@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('offer_product_id', $product?->id) == $p->id)>{{ $p->name }} ({{ $money($p->price_yearly) }}/বছর)</option>@endforeach</select></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label for="offer_price" class="block text-sm mb-1">অফারের দাম</label><input id="offer_price" name="offer_price" type="number" step="0.01" min="1" required value="{{ old('offer_price', \App\Models\Setting::get('offer_price')) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label for="offer_ends_on" class="block text-sm mb-1">শেষ তারিখ (রাত ১২টা পর্যন্ত)</label><input id="offer_ends_on" name="offer_ends_on" type="date" required value="{{ old('offer_ends_on', \App\Models\Setting::get('offer_ends_on')) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        @if($tld)<p class="text-sm text-slate-600">.com প্রথম বছর {{ $money($tld->register_price) }}, রিনিউ {{ $money($tld->renew_price) }}। বদলাতে চাইলে <a href="{{ route('admin.tlds') }}" class="text-indigo-600">TLD দাম</a> পেজে যান।</p>@else<p class="text-sm text-rose-700">.com এক্সটেনশন বন্ধ আছে, তাই অফার চলবে না। <a href="{{ route('admin.tlds') }}" class="underline">TLD দাম</a> পেজে চালু করুন।</p>@endif
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="offer_active" value="1" @checked(old('offer_active', \App\Models\Setting::get('offer_active')))> অফার চালু (ওয়েবসাইটে পেজ ও ব্যানার দেখাবে)</label>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
@endsection
