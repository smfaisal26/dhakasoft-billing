@extends('layouts.app')
@section('title', 'ক্লায়েন্ট')
@section('content')
<div class="max-w-lg mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $client->exists ? 'ক্লায়েন্ট এডিট' : 'নতুন ক্লায়েন্ট' }}</h1>
    <form method="POST" action="{{ $client->exists ? route('admin.clients.update', $client) : route('admin.clients.store') }}" class="space-y-4">@csrf
        @foreach(['name' => 'নাম', 'email' => 'ইমেইল', 'phone' => 'মোবাইল', 'company' => 'কোম্পানি', 'address' => 'ঠিকানা'] as $f => $l)
            <div><label class="block text-sm mb-1">{{ $l }}</label><input name="{{ $f }}" value="{{ old($f, $client->$f) }}" class="w-full border rounded-lg px-3 py-2" {{ in_array($f, ['name', 'email']) ? 'required' : '' }}></div>
        @endforeach
        <div><label class="block text-sm mb-1">স্ট্যাটাস</label><select name="status" class="w-full border rounded-lg px-3 py-2"><option value="active">Active</option><option value="inactive" @selected(old('status', $client->status) === 'inactive')>Inactive</option></select></div>
        <div><label class="block text-sm mb-1">পাসওয়ার্ড {{ $client->exists ? '(পরিবর্তন করতে চাইলে)' : '' }}</label><input name="password" type="password" autocomplete="new-password" class="w-full border rounded-lg px-3 py-2" {{ $client->exists ? '' : 'required' }}></div>
        @unless($client->exists)<p class="text-sm text-slate-500">সেভ করলে লগইনের ঠিকানা ও ইমেইল ক্লায়েন্টের ইমেইলে ও মোবাইলে SMS-এ চলে যাবে (স্ট্যাটাস Active হলে)। পাসওয়ার্ড যাবে না, সেটা নিজে জানিয়ে দিন।</p>@endunless
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
@endsection
