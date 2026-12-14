@extends('layouts.app')
@section('title', 'পেমেন্ট')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold">পেমেন্ট</h1>
    <div class="flex gap-2 text-sm">@foreach(['' => 'সব', 'pending' => 'Pending', 'completed' => 'Completed', 'failed' => 'Failed', 'rejected' => 'Rejected'] as $k => $l)<a href="?status={{ $k }}" class="px-3 py-1 rounded {{ (string) request('status') === $k ? 'bg-slate-800 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div>
</div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">তারিখ</th><th class="p-3">ক্লায়েন্ট</th><th class="p-3">ইনভয়েস</th><th class="p-3">গেটওয়ে</th><th class="p-3">TrxID</th><th class="p-3">টাকা</th><th class="p-3">স্ট্যাটাস</th><th class="p-3"></th></tr></thead>
    <tbody>
    @forelse($payments as $p)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3">{{ $p->created_at->format('d M Y H:i') }}</td>
            <td class="p-3">{{ $p->user->name }}</td>
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.invoices.show', $p->invoice) }}">{{ $p->invoice->number }}</a></td>
            <td class="p-3">{{ strtoupper($p->gateway) }}<div class="text-xs text-slate-500">{{ $p->note }}</div></td>
            <td class="p-3 font-mono text-xs">{{ $p->trx_id }}</td>
            <td class="p-3">{{ \App\Services\Billing::money($p->amount) }}</td>
            <td class="p-3">@include('partials.status', ['s' => $p->status])</td>
            <td class="p-3 whitespace-nowrap">@if($p->status === 'pending' && $p->gateway === 'manual')
                <form method="POST" action="{{ route('admin.payments.approve', $p) }}" class="inline">@csrf<button class="bg-emerald-600 text-white rounded px-2 py-1 text-xs">Approve</button></form>
                <form method="POST" action="{{ route('admin.payments.reject', $p) }}" class="inline">@csrf<button class="bg-rose-600 text-white rounded px-2 py-1 text-xs">Reject</button></form>
            @endif</td>
        </tr>
    @empty
        <tr><td colspan="8" class="p-6 text-center text-slate-500">কোনো পেমেন্ট নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
