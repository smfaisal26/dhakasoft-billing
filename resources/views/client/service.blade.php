@extends('layouts.app')
@section('title', $service->product->name)
@section('content')
<h1 class="text-2xl font-bold mb-6">{{ $service->label() }}</h1>
<div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl shadow p-6 space-y-2 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">স্ট্যাটাস</span>@include('partials.status', ['s' => $service->status])</div>
        <div class="flex justify-between"><span class="text-slate-500">বিলিং সাইকেল</span><span>{{ ucfirst($service->billing_cycle) }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">দাম</span><span>{{ \App\Services\Billing::money($service->price) }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">পরবর্তী ডিউ</span><span>{{ $service->next_due_date?->format('d M Y') }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">অর্ডারের তারিখ</span><span>{{ $service->created_at->format('d M Y') }}</span></div>
        <a href="{{ route('client.tickets.create', ['service' => $service->id]) }}" class="inline-block mt-4 text-indigo-600">এই সার্ভিস নিয়ে সাপোর্ট টিকেট খুলুন &rarr;</a>
    </div>
    <div class="bg-white rounded-xl shadow p-6">
        <h2 class="font-semibold mb-3">ইনভয়েস</h2>
        @foreach($service->invoiceItems->sortByDesc('id') as $item)
            <a href="{{ route('client.invoices.show', $item->invoice) }}" class="flex justify-between py-2 border-t text-sm"><span>{{ $item->invoice->number }}</span><span>{{ \App\Services\Billing::money($item->amount) }} @include('partials.status', ['s' => $item->invoice->status])</span></a>
        @endforeach
    </div>
</div>
@endsection
