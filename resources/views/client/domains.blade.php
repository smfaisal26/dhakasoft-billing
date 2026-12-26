@extends('layouts.app')
@section('title', 'আমার ডোমেইন')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">আমার ডোমেইন</h1>@if(auth()->user()->hasMenu('domain_search'))<a href="{{ route('domains.search') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন ডোমেইন</a>@endif</div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">ডোমেইন</th><th class="p-3">রেজিস্ট্রেশন</th><th class="p-3">মেয়াদ শেষ</th><th class="p-3">অটো রিনিউ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($domains as $d)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600 font-semibold" href="{{ route('client.domains.show', $d) }}">{{ $d->domain }}</a></td>
            <td class="p-3">{{ $d->registration_date?->format('d M Y') ?? '-' }}</td>
            <td class="p-3">{{ $d->expiry_date?->format('d M Y') ?? '-' }}</td>
            <td class="p-3">{{ $d->auto_renew ? 'চালু' : 'বন্ধ' }}</td>
            <td class="p-3">@include('partials.status', ['s' => $d->status])</td>
        </tr>
    @empty
        <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো ডোমেইন নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $domains->links() }}</div>
@endsection
