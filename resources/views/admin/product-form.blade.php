@extends('layouts.app')
@section('title', 'প্রোডাক্ট')
@section('content')
@php($type = old('type', $product->type))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $product->exists ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট' }}</h1>
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">নাম</label><input name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">টাইপ</label><select id="product-type" name="type" class="w-full border rounded-lg px-3 py-2">@foreach(\App\Models\Product::TYPES as $t => $label)<option value="{{ $t }}" @selected($type === $t)>{{ $label }}</option>@endforeach</select></div>
        <p data-only="sms" @if($type !== 'sms') hidden @endif class="rounded-lg bg-amber-50 text-amber-800 text-sm p-3">ইনভয়েস পেইড হলে প্রোডাক্টের দাম (ডিসকাউন্ট বাদে) ক্লায়েন্টের SMS ব্যালান্সে যোগ হবে। সেটআপ ফি যোগ হবে না।</p>
        <div data-only="hosting" @if($type !== 'hosting') hidden @endif class="rounded-lg bg-slate-50 p-4 space-y-3">
            <div><label class="block text-sm mb-1">অটো সেটআপ মডিউল</label><select name="module" class="w-full border rounded-lg px-3 py-2"><option value="none">কোনোটি না (ম্যানুয়াল)</option><option value="cpanel" @selected(old('module', $product->module) === 'cpanel')>cPanel / WHM</option></select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm mb-1">সার্ভার</label><select name="server_id" class="w-full border rounded-lg px-3 py-2"><option value="">অটো (সবচেয়ে ফাঁকা)</option>@foreach($servers as $sv)<option value="{{ $sv->id }}" @selected(old('server_id', $product->server_id) == $sv->id)>{{ $sv->name }}</option>@endforeach</select></div>
                <div><label class="block text-sm mb-1">WHM প্যাকেজের নাম</label><input name="package_name" value="{{ old('package_name', $product->package_name) }}" placeholder="root_starter" class="w-full border rounded-lg px-3 py-2"></div>
            </div>
        </div>
        <div><label class="block text-sm mb-1">বিবরণ (প্রতি লাইনে একটি ফিচার)</label><textarea name="description" rows="5" class="w-full border rounded-lg px-3 py-2">{{ old('description', $product->description) }}</textarea></div>
        <div class="grid grid-cols-3 gap-3">
            <div><label class="block text-sm mb-1">মাসিক দাম</label><input name="price_monthly" type="number" step="0.01" value="{{ old('price_monthly', $product->price_monthly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">বার্ষিক দাম</label><input name="price_yearly" type="number" step="0.01" value="{{ old('price_yearly', $product->price_yearly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">সেটআপ ফি</label><input name="setup_fee" type="number" step="0.01" value="{{ old('setup_fee', $product->setup_fee ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <p class="text-xs text-slate-500">যে সাইকেল দিতে চান না সেটা খালি রাখুন।</p>
        <div><label class="block text-sm mb-1">সাজানোর ক্রম</label><input name="sort" type="number" value="{{ old('sort', $product->sort ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        <div data-except="sms" @if($type === 'sms') hidden @endif><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_domain" value="1" @checked(old('requires_domain', $product->requires_domain))> অর্ডারে ডোমেইন লাগবে</label></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $product->active))> স্টোরে দেখাবে (Active)</label>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
<script>
document.getElementById('product-type').addEventListener('change', function () {
    document.querySelectorAll('[data-only]').forEach(el => { el.hidden = el.dataset.only !== this.value; });
    document.querySelectorAll('[data-except]').forEach(el => { el.hidden = el.dataset.except === this.value; });
});
</script>
@endsection
