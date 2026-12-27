@extends('layouts.app')
@section('title', 'নতুন ইনভয়েস')
@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">নতুন ইনভয়েস (কাস্টম)</h1>
    <form method="POST" action="{{ route('admin.invoices.store') }}" class="space-y-4">@csrf
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">ক্লায়েন্ট</label><select name="user_id" required class="w-full border rounded-lg px-3 py-2">@foreach($clients as $c)<option value="{{ $c->id }}" @selected(old('user_id', $selected) == $c->id)>{{ $c->name }} ({{ $c->email }})</option>@endforeach</select></div>
            <div><label class="block text-sm mb-1">ডিউ তারিখ</label><input type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div>
            <label class="block text-sm mb-1">আইটেম</label>
            @for($i = 0; $i < 5; $i++)
                <div class="grid grid-cols-4 gap-2 mb-1"><input name="items[{{ $i }}][description]" value="{{ old("items.$i.description") }}" placeholder="বিবরণ" class="col-span-3 border rounded-lg px-3 py-2"><input name="items[{{ $i }}][amount]" value="{{ old("items.$i.amount") }}" type="number" step="0.01" placeholder="টাকা" class="border rounded-lg px-3 py-2"></div>
                <label class="flex items-center gap-2 text-sm text-slate-600 mb-3"><input type="checkbox" name="items[{{ $i }}][sms_topup]" value="1" @checked(old("items.$i.sms_topup"))> Bulk SMS: পেইড হলে এই টাকা SMS ব্যালান্সে যোগ হবে</label>
            @endfor
        </div>
        <div><label class="block text-sm mb-1">নোট</label><textarea name="notes" class="w-full border rounded-lg px-3 py-2">{{ old('notes') }}</textarea></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">ইনভয়েস তৈরি</button>
    </form>
</div>
@endsection
