@extends('layouts.app')
@section('title', 'ডোমেইন')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold">ডোমেইন</h1>
    <div class="flex gap-2 text-sm">@foreach(['' => 'সব', 'pending' => 'Pending', 'active' => 'Active', 'expired' => 'Expired', 'failed' => 'Failed', 'cancelled' => 'Cancelled'] as $k => $l)<a href="?status={{ $k }}" class="px-3 py-1 rounded {{ (string) request('status') === $k ? 'bg-slate-800 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div>
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="ডোমেইন খুঁজুন" class="border rounded-lg px-3 py-2 text-sm"><button class="bg-white border rounded-lg px-3 text-sm">খুঁজুন</button></form>
</div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">ডোমেইন</th><th class="p-3">ক্লায়েন্ট</th><th class="p-3">রেজিস্ট্রার</th><th class="p-3">মেয়াদ শেষ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($domains as $d)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.domains.show', $d) }}">{{ $d->domain }}</a>@unless($d->auto_register)<span class="text-xs text-amber-600"> (ম্যানুয়াল)</span>@endunless</td>
            <td class="p-3"><a href="{{ route('admin.clients.show', $d->user) }}">{{ $d->user->name }}</a></td>
            <td class="p-3">{{ $d->registrar ?? '-' }}</td>
            <td class="p-3">{{ $d->expiry_date?->format('d M Y') ?? '-' }}</td>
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
