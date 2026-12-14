@extends('layouts.app')
@section('title', 'প্রোফাইল')
@section('content')
<div class="max-w-lg mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">প্রোফাইল</h1>
    <form method="POST" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">ইমেইল</label><input value="{{ $user->email }}" disabled class="w-full border rounded-lg px-3 py-2 bg-slate-50"></div>
        <div><label class="block text-sm mb-1">নাম</label><input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">মোবাইল</label><input name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">কোম্পানি</label><input name="company" value="{{ old('company', $user->company) }}" class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">ঠিকানা</label><textarea name="address" class="w-full border rounded-lg px-3 py-2">{{ old('address', $user->address) }}</textarea></div>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">নতুন পাসওয়ার্ড</label><input name="password" type="password" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">আবার পাসওয়ার্ড</label><input name="password_confirmation" type="password" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
@endsection
