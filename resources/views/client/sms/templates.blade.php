@extends('layouts.app')
@section('title', 'SMS টেমপ্লেট')
@section('content')
<h1 class="text-2xl font-bold mb-6">SMS টেমপ্লেট</h1>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        @forelse($templates as $t)
            <div class="bg-white rounded-xl shadow p-5">
                <form method="POST" action="{{ route('client.sms.templates.update', $t) }}" class="space-y-2">@csrf<input name="name" value="{{ $t->name }}" aria-label="নাম" required class="w-full border rounded-lg px-3 py-2 font-semibold"><textarea name="body" rows="3" aria-label="মেসেজ" required class="w-full border rounded-lg px-3 py-2">{{ $t->body }}</textarea><button class="border rounded-lg px-4 py-1.5 text-sm">সেভ</button></form>
                <form method="POST" action="{{ route('client.sms.templates.delete', $t) }}" onsubmit="return confirm('টেমপ্লেট মুছবেন?')" class="mt-2">@csrf<button class="text-rose-600 text-sm">মুছুন</button></form>
            </div>
        @empty <p class="bg-white rounded-xl shadow p-6 text-center text-slate-500">বারবার লাগে এমন মেসেজ এখানে সেভ করে রাখুন।</p> @endforelse
    </div>
    <form method="POST" action="{{ route('client.sms.templates.store') }}" class="bg-white rounded-xl shadow p-5 space-y-3 h-fit">@csrf
        <h2 class="font-semibold">নতুন টেমপ্লেট</h2><label class="block text-sm" for="t-name">নাম</label><input id="t-name" name="name" required maxlength="100" class="w-full border rounded-lg px-3 py-2"><label class="block text-sm" for="t-body">মেসেজ ({name} আর {phone} ব্যবহার করা যায়)</label><textarea id="t-body" name="body" rows="5" required maxlength="2000" class="w-full border rounded-lg px-3 py-2"></textarea><button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">সেভ</button></form>
</div>
@endsection
