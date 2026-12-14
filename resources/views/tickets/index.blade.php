@extends('layouts.app')
@section('title', 'সাপোর্ট টিকেট')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">সাপোর্ট টিকেট</h1>
    @if($admin)
        <div class="flex gap-2 text-sm">@foreach(['' => 'সব', 'open' => 'Open', 'customer_reply' => 'Customer reply', 'answered' => 'Answered', 'closed' => 'Closed'] as $k => $l)<a href="?status={{ $k }}" class="px-3 py-1 rounded {{ request('status') === $k || (! request('status') && $k === '') ? 'bg-slate-800 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div>
    @else
        <a href="{{ route('client.tickets.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন টিকেট</a>
    @endif
</div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">#</th><th class="p-3">বিষয়</th>@if($admin)<th class="p-3">ক্লায়েন্ট</th>@endif<th class="p-3">বিভাগ</th><th class="p-3">প্রায়োরিটি</th><th class="p-3">সর্বশেষ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($tickets as $t)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3">{{ $t->id }}</td>
            <td class="p-3"><a class="text-indigo-600" href="{{ route($admin ? 'admin.tickets.show' : 'client.tickets.show', $t) }}">{{ $t->subject }}</a></td>
            @if($admin)<td class="p-3">{{ $t->user->name }}</td>@endif
            <td class="p-3">{{ ucfirst($t->department) }}</td>
            <td class="p-3">{{ ucfirst($t->priority) }}</td>
            <td class="p-3">{{ $t->last_reply_at?->diffForHumans() }}</td>
            <td class="p-3">@include('partials.status', ['s' => $t->status])</td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-slate-500">কোনো টিকেট নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
