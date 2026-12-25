@extends('layouts.app')
@section('title', 'কন্টাক্ট গ্রুপ')
@section('content')
<h1 class="text-2xl font-bold mb-6">কন্টাক্ট গ্রুপ</h1>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl shadow h-fit">
        @forelse($groups as $g)
            <a href="{{ route('client.sms.groups.show', $g) }}" class="flex justify-between p-4 border-t first:border-0 hover:bg-slate-50"><span class="font-medium text-indigo-600">{{ $g->name }}</span><span class="text-sm text-slate-500">{{ number_format($g->contacts_count) }} নম্বর</span></a>
        @empty <p class="p-6 text-center text-slate-500">কোনো গ্রুপ নেই। পাশের ফর্ম থেকে প্রথম গ্রুপ বানান।</p> @endforelse
    </div>
    <div class="space-y-6">
        <form method="POST" action="{{ route('client.sms.groups.store') }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
            <label for="group-name" class="font-semibold block">নতুন গ্রুপ</label><input id="group-name" name="name" required maxlength="100" placeholder="যেমন: নিয়মিত কাস্টমার" class="w-full border rounded-lg px-3 py-2"><button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">তৈরি করুন</button></form>
        @if(auth()->user()->isAdmin())
            <form method="POST" action="{{ route('client.sms.groups.clients') }}" class="bg-white rounded-xl shadow p-5">@csrf<p class="text-sm mb-3">আপনার সব চালু বিলিং ক্লায়েন্টের নম্বর এক গ্রুপে নিন।</p><button class="w-full border rounded-lg py-2 font-semibold">ক্লায়েন্টদের গ্রুপ বানান / আপডেট</button></form>
        @endif
        <div class="bg-white rounded-xl shadow p-5"><h2 class="font-semibold mb-1">SMS পাবে না</h2><p class="text-xs text-slate-500 mb-3">যারা SMS পেতে চান না তাদের নম্বর রাখুন।</p>
            <form method="POST" action="{{ route('client.sms.blocks.store') }}" class="flex gap-2 mb-3">@csrf<input name="phone" required aria-label="মোবাইল নম্বর" placeholder="01XXXXXXXXX" class="min-w-0 flex-1 border rounded-lg px-3 py-2 font-mono text-sm"><button class="border rounded-lg px-3">যোগ</button></form>
            <div class="max-h-64 overflow-y-auto">@foreach($blocks as $b)<form method="POST" action="{{ route('client.sms.blocks.delete', $b) }}" class="flex justify-between text-sm py-1.5 border-t">@csrf<span class="font-mono">{{ $b->phone }}</span><button class="text-rose-600">সরান</button></form>@endforeach</div></div>
    </div>
</div>
@endsection
