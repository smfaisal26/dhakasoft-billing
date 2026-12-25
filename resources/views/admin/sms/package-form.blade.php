@extends('layouts.app')
@section('title', 'SMS প্যাকেজ')
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8"><h1 class="text-2xl font-bold mb-6">{{ $package->exists ? 'প্যাকেজ এডিট' : 'নতুন SMS প্যাকেজ' }}</h1>
<form method="POST" action="{{ $package->exists ? route('admin.sms.packages.update', $package) : route('admin.sms.packages.store') }}" class="space-y-4">@csrf
    <div><label for="name" class="block text-sm mb-1">নাম</label><input id="name" name="name" value="{{ old('name', $package->name) }}" required maxlength="100" class="w-full border rounded-lg px-3 py-2"></div>
    <div><label for="audience" class="block text-sm mb-1">কার জন্য</label><select id="audience" name="audience" class="w-full border rounded-lg px-3 py-2"><option value="client" @selected(old('audience', $package->audience) === 'client')>ক্লায়েন্ট</option><option value="reseller" @selected(old('audience', $package->audience) === 'reseller')>রিসেলার</option></select></div>
    <div class="grid grid-cols-3 gap-3"><div><label for="credits" class="block text-sm mb-1">SMS সংখ্যা</label><input id="credits" type="number" min="1" name="credits" value="{{ old('credits', $package->credits) }}" required class="w-full border rounded-lg px-3 py-2"></div><div><label for="price" class="block text-sm mb-1">মোট দাম</label><input id="price" type="number" min="1" step="0.01" name="price" value="{{ old('price', $package->price) }}" required class="w-full border rounded-lg px-3 py-2"></div><div><label for="sort" class="block text-sm mb-1">ক্রম</label><input id="sort" type="number" min="0" name="sort" value="{{ old('sort', $package->sort) }}" class="w-full border rounded-lg px-3 py-2"></div></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $package->active))> চালু</label>
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
</form></div>
@endsection
