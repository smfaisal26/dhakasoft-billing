@extends('layouts.app')
@section('title', 'প্রোডাক্ট')
@section('content')
@php($type = old('type', $product->type))
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $product->exists ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট' }}</h1>
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">নাম</label><input name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">টাইপ</label><select id="product-type" name="type" class="w-full border rounded-lg px-3 py-2">@foreach(\App\Models\Product::types() as $t => $label)<option value="{{ $t }}" @selected($type === $t)>{{ $label }}</option>@endforeach</select></div>
        <div data-only="sms" @if($type !== 'sms') hidden @endif class="rounded-lg bg-amber-50 p-4 space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div><label for="price_once" class="block text-sm mb-1">রিচার্জের পরিমাণ (টাকা)</label><input id="price_once" name="price_once" type="number" step="0.01" min="1" value="{{ old('price_once', $product->price_once ?? $product->price_monthly) }}" placeholder="125000" class="w-full border rounded-lg px-3 py-2"></div>
                <div><label for="sms_rate" class="block text-sm mb-1">প্রতি SMS-এর রেট</label><input id="sms_rate" name="sms_rate" type="number" step="0.0001" min="0.01" value="{{ old('sms_rate', $product->sms_rate !== null ? (float) $product->sms_rate : '') }}" placeholder="0.25" class="w-full border rounded-lg px-3 py-2"></div>
                <div><label for="sms_masking" class="block text-sm mb-1">ধরন</label><select id="sms_masking" name="sms_masking" class="w-full border rounded-lg px-3 py-2"><option value="0">Non-masking (নম্বর থেকে)</option><option value="1" @selected(old('sms_masking', $product->sms_masking))>Masking (ব্র্যান্ড নামে)</option></select></div>
                <div><label for="sms_validity" class="block text-sm mb-1">মেয়াদ</label><input id="sms_validity" name="sms_validity" maxlength="60" value="{{ old('sms_validity', $product->sms_validity) }}" placeholder="3 Years (Carry Forward)" class="w-full border rounded-lg px-3 py-2"></div>
            </div>
            <p class="text-sm">SMS সংখ্যা: <b id="sms-quantity">-</b></p>
            <p class="text-xs text-amber-800">ইনভয়েস পেইড হলে টাকা ক্লায়েন্টের SMS ব্যালান্সে যোগ হবে, আর ক্লায়েন্ট এই রেট পাবেন (আগের রেট এর চেয়ে কম হলে আগেরটাই থাকবে)। মেয়াদ শুধু কার্ডে দেখায়, ব্যালান্স নিজে থেকে শেষ হয় না।</p>
        </div>
        <div data-only="hosting" @if($type !== 'hosting') hidden @endif class="rounded-lg bg-slate-50 p-4 space-y-3">
            <div><label class="block text-sm mb-1">অটো সেটআপ মডিউল</label><select name="module" class="w-full border rounded-lg px-3 py-2"><option value="none">কোনোটি না (ম্যানুয়াল)</option><option value="cpanel" @selected(old('module', $product->module) === 'cpanel')>cPanel / WHM</option></select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm mb-1">সার্ভার</label><select name="server_id" class="w-full border rounded-lg px-3 py-2"><option value="">অটো (সবচেয়ে ফাঁকা)</option>@foreach($servers as $sv)<option value="{{ $sv->id }}" @selected(old('server_id', $product->server_id) == $sv->id)>{{ $sv->name }}</option>@endforeach</select></div>
                <div><label class="block text-sm mb-1">WHM প্যাকেজের নাম</label><input name="package_name" value="{{ old('package_name', $product->package_name) }}" placeholder="root_starter" class="w-full border rounded-lg px-3 py-2"></div>
            </div>
        </div>
        <div><label class="block text-sm mb-1">বিবরণ (প্রতি লাইনে একটি ফিচার)</label><textarea id="description" name="description" rows="5" class="w-full border rounded-lg px-3 py-2">{{ old('description', $product->description) }}</textarea></div>
        <p data-only="sms" @if($type !== 'sms') hidden @endif class="text-xs text-slate-500">কার্ডে আলাদা সারি হবে। "লেখা: মান" এভাবে লিখুন, যেমন No Hidden Charge: All Included</p>
        <div data-except="sms" @if($type === 'sms') hidden @endif class="space-y-2">
        <div class="grid grid-cols-3 gap-3">
            <div><label class="block text-sm mb-1">মাসিক দাম</label><input name="price_monthly" type="number" step="0.01" value="{{ old('price_monthly', $product->price_monthly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">বার্ষিক দাম</label><input name="price_yearly" type="number" step="0.01" value="{{ old('price_yearly', $product->price_yearly) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">সেটআপ ফি</label><input name="setup_fee" type="number" step="0.01" value="{{ old('setup_fee', $product->setup_fee ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <p class="text-xs text-slate-500">যে সাইকেল দিতে চান না সেটা খালি রাখুন।</p>
        </div>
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
    const description = document.getElementById('description');
    if (this.value === 'sms' && description.value.trim() === '') { description.value = 'No Hidden Charge: All Included'; }
});
(() => {
    const price = document.getElementById('price_once'), rate = document.getElementById('sms_rate');
    const show = () => {
        const units = Math.round(rate.value * 10000);
        document.getElementById('sms-quantity').textContent = units > 0 && price.value > 0 ? Math.floor(Math.round(price.value * 10000) / units).toLocaleString('en-US') : '-';
    };
    [price, rate].forEach(el => el.addEventListener('input', show));
    show();
})();
</script>
@endsection
