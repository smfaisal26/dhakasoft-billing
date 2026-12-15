@extends('layouts.app')
@section('title', 'কুপন')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">কুপন</h1><a href="{{ route('admin.coupons.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন কুপন</a></div>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">কোড</th><th class="p-3">ছাড়</th><th class="p-3">কিসে</th><th class="p-3">রিনিউতেও</th><th class="p-3">ব্যবহার</th><th class="p-3">মেয়াদ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($coupons as $c)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3 font-mono"><a class="text-indigo-600" href="{{ route('admin.coupons.edit', $c) }}">{{ $c->code }}</a></td>
            <td class="p-3">{{ $c->label() }}</td>
            <td class="p-3">{{ ['all' => 'সব', 'hosting' => 'হোস্টিং', 'domain' => 'ডোমেইন'][$c->applies_to] ?? $c->applies_to }}</td>
            <td class="p-3">{{ $c->recurring ? 'হ্যাঁ' : 'না' }}</td>
            <td class="p-3">{{ $c->uses }}{{ $c->max_uses ? ' / '.$c->max_uses : '' }}</td>
            <td class="p-3">{{ $c->expires_at?->format('d M Y') ?? 'নেই' }}</td>
            <td class="p-3">@include('partials.status', ['s' => $c->isUsableFor($c->applies_to === 'all' ? 'hosting' : $c->applies_to) ? 'active' : 'inactive'])</td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-slate-500">কোনো কুপন নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
