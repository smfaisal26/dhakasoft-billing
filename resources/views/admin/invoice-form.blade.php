@extends('layouts.app')
@section('title', 'নতুন ইনভয়েস')
@section('content')
<div class="max-w-4xl mx-auto bg-white rounded-xl shadow p-5 sm:p-8">
    <h1 class="text-2xl font-bold mb-6">নতুন ইনভয়েস (কাস্টম)</h1>
    <form method="POST" action="{{ route('admin.invoices.store') }}" class="space-y-4">@csrf
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">ক্লায়েন্ট</label><select name="user_id" required class="w-full border rounded-lg px-3 py-2">@foreach($clients as $c)<option value="{{ $c->id }}" @selected(old('user_id', $selected) == $c->id)>{{ $c->name }} ({{ $c->email }})</option>@endforeach</select></div>
            <div><label class="block text-sm mb-1">ডিউ তারিখ</label><input type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div>
            <div class="text-sm mb-1">আইটেম</div>
            <div id="items" class="space-y-3">
                @foreach(array_values(old('items', [[]])) as $i => $item)@include('admin._invoice-item', ['i' => $i, 'item' => $item])@endforeach
            </div>
            <template id="item-template">@include('admin._invoice-item', ['i' => '__i__', 'item' => []])</template>
            <p id="sms-hint" hidden class="text-xs text-indigo-700 mt-2">ইনভয়েস পেইড হলে Bulk SMS আইটেমের টাকা ক্লায়েন্টের SMS ব্যালান্সে যোগ হবে।</p>
            <div class="flex justify-between items-center gap-4 mt-3">
                <button type="button" id="add-item" class="text-sm font-semibold text-indigo-600">+ আরেকটা আইটেম</button>
                <div class="text-lg font-bold">মোট: <span id="total"></span></div>
            </div>
        </div>
        <div><label class="block text-sm mb-1">নোট</label><textarea name="notes" class="w-full border rounded-lg px-3 py-2">{{ old('notes') }}</textarea></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">ইনভয়েস তৈরি</button>
    </form>
</div>
<script>
(() => {
    const items = document.getElementById('items');
    let next = items.children.length;
    const symbol = @json(\App\Models\Setting::get('currency_symbol'));
    const money = cents => (cents < 0 ? '-' : '') + symbol + (Math.abs(cents) / 100).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    // Whole numbers only, so the preview rounds exactly like the saved amount.
    const amount = item => {
        const units = Math.round(item.querySelector('[data-quantity]').value * 100 || 100) * Math.round(item.querySelector('[data-rate]').value * 10000);
        return Math.sign(units) * Math.round(Math.abs(units) / 10000);
    };
    const refresh = () => {
        let total = 0;
        for (const item of items.children) {
            const cents = amount(item);
            total += cents;
            item.querySelector('[data-amount]').textContent = money(cents);
        }
        document.getElementById('total').textContent = money(total);
        document.getElementById('sms-hint').hidden = ! items.querySelector('[type=checkbox]:checked');
        items.querySelectorAll('[data-remove]').forEach(el => el.classList.toggle('invisible', items.children.length === 1));
    };
    document.getElementById('add-item').addEventListener('click', () => {
        items.insertAdjacentHTML('beforeend', document.getElementById('item-template').innerHTML.replaceAll('__i__', next++));
        refresh();
        items.lastElementChild.querySelector('input').focus();
    });
    items.addEventListener('click', e => {
        const button = e.target.closest('[data-remove]');
        if (button) {
            button.closest('[data-item]').remove();
            refresh();
        }
    });
    items.addEventListener('input', refresh);
    refresh();
})();
</script>
@endsection
