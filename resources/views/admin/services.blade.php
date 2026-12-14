@extends('layouts.app')
@section('title', 'সার্ভিস')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold">সার্ভিস</h1>
    <div class="flex gap-2 text-sm">@foreach(['' => 'সব', 'pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended', 'cancelled' => 'Cancelled'] as $k => $l)<a href="?status={{ $k }}" class="px-3 py-1 rounded {{ (string) request('status') === $k ? 'bg-slate-800 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div>
</div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">সার্ভিস</th><th class="p-3">ক্লায়েন্ট</th><th class="p-3">দাম</th><th class="p-3">পরবর্তী ডিউ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($services as $s)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.services.show', $s) }}">{{ $s->label() }}</a></td>
            <td class="p-3"><a href="{{ route('admin.clients.show', $s->user) }}">{{ $s->user->name }}</a></td>
            <td class="p-3">{{ \App\Services\Billing::money($s->price) }}/{{ $s->billing_cycle }}</td>
            <td class="p-3">{{ $s->next_due_date?->format('d M Y') }}</td>
            <td class="p-3">@include('partials.status', ['s' => $s->status])</td>
        </tr>
    @empty
        <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো সার্ভিস নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $services->links() }}</div>
@endsection
