@extends('layouts.app')
@section('title', 'প্রোডাক্ট')
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $product->exists ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট' }}</h1>
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">নাম</label><input name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">টাইপ</label><select name="type" class="w-full border rounded-lg px-3 py-2">@foreach(['hosting', 'domain', 'service'] as $t)<option @selected(old('type', $product->type) === $t)>{{ $t }}</option>@endforeach</select></div>
        <div><label class="block text-sm mb-1">বিবরণ (প্রতি লাইনে একটি ফিচার)</label><textarea name="description" rows="5" class="w-full border rounded-lg px-3 py-2">{{ old('description', $product->description) }}</textarea></div>
        <div class="grid grid-cols-3 gap-3">
            <div><label class="block text-sm mb-1">মাসিক দাম</label><input name="price_monthly" type="number" step="0.01" value="{{ old('price_monthly', $product->price_monthly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">বার্ষিক দাম</label><input name="price_yearly" type="number" step="0.01" value="{{ old('price_yearly', $product->price_yearly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">সেটআপ ফি</label><input name="setup_fee" type="number" step="0.01" value="{{ old('setup_fee', $product->setup_fee ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <p class="text-xs text-slate-500">যে সাইকেল দিতে চান না সেটা খালি রাখুন।</p>
        <div><label class="block text-sm mb-1">সাজানোর ক্রম</label><input name="sort" type="number" value="{{ old('sort', $product->sort ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_domain" value="1" @checked(old('requires_domain', $product->requires_domain))> অর্ডারে ডোমেইন লাগবে</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $product->active))> স্টোরে দেখাবে (Active)</label>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
@endsection
