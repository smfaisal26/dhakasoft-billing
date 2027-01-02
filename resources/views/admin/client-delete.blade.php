@extends('layouts.app')
@section('title', 'ক্লায়েন্ট ডিলিট')
@section('content')
<div class="max-w-lg mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-1">ক্লায়েন্ট ডিলিট</h1>
    <p class="text-sm text-slate-500 mb-6">{{ $client->name }} &middot; {{ $client->email }}</p>
    @if($blockers->isNotEmpty())
        <p class="font-semibold mb-2">আগে এগুলো বন্ধ করুন, তারপর ডিলিট করা যাবে:</p>
        <ul class="text-sm mb-4">
            @foreach($blockers as $b)<li class="flex justify-between gap-3 border-t py-2"><a href="{{ $b['url'] }}" class="text-indigo-600">{{ $b['label'] }}</a>@include('partials.status', ['s' => $b['status']])</li>@endforeach
        </ul>
        <p class="text-xs text-slate-500 mb-6">হোস্টিং হলে সার্ভার থেকে অ্যাকাউন্ট মুছতে সার্ভিসের পেজে "টার্মিনেট" চাপুন। অন্য সার্ভিস বা ডোমেইনের স্ট্যাটাস Cancelled করুন।</p>
        <a href="{{ route('admin.clients.show', $client) }}" class="inline-block border bg-white rounded-lg px-4 py-2 text-sm">ফিরে যান</a>
    @else
        <p class="font-semibold mb-2">ক্লায়েন্টের সাথে এগুলোও মুছে যাবে:</p>
        <ul class="text-sm mb-4">
            @foreach([...(config('app.sms_only') ? [] : ['সার্ভিস' => $client->services_count, 'ডোমেইন' => $client->domains_count]), 'ইনভয়েস' => $client->invoices_count, 'টিকেট' => $client->tickets_count] as $label => $count)
                <li class="flex justify-between border-t py-2"><span>{{ $label }}</span><span>{{ $count }}টি</span></li>
            @endforeach
            @unless(config('app.sms_url'))<li class="flex justify-between border-t py-2"><span>SMS ব্যালেন্স</span><span>{{ \App\Services\Sms\SmsMoney::format($client->sms_balance) }}</span></li>@endunless
        </ul>
        @if($received > 0)<p class="bg-amber-100 text-amber-800 rounded-lg px-4 py-3 text-sm mb-4">এই ক্লায়েন্টের পেমেন্ট {{ \App\Services\Billing::money($received) }} আপনার আয়ের হিসাব থেকেও বাদ যাবে। হিসাব রাখতে চাইলে ডিলিট না করে <a href="{{ route('admin.clients.edit', $client) }}" class="text-indigo-600">স্ট্যাটাস Inactive</a> করুন।</p>@endif
        @if($client->sms_clients_count > 0)<p class="bg-amber-100 text-amber-800 rounded-lg px-4 py-3 text-sm mb-4">এই রিসেলারের {{ $client->sms_clients_count }} জন SMS ক্লায়েন্ট সরাসরি আপনার ক্লায়েন্ট হয়ে যাবে।</p>@endif
        <p class="text-sm text-rose-700 mb-4">একবার ডিলিট করলে আর ফেরত আনা যাবে না।</p>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.clients.destroy', $client) }}">@csrf<button class="bg-rose-600 text-white rounded-lg px-4 py-2 text-sm font-semibold">হ্যাঁ, ডিলিট করুন</button></form>
            <a href="{{ route('admin.clients.show', $client) }}" class="border bg-white rounded-lg px-4 py-2 text-sm">না, ফিরে যান</a>
        </div>
    @endif
</div>
@endsection
