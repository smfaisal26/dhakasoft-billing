@extends('layouts.app')
@section('title', 'Invoice '.$invoice->number)
@section('content')
@php($m = fn ($v) => \App\Services\Billing::money($v))
@php($paid = $invoice->payments->where('status', 'completed')->sum('amount'))
@php($balance = max(0, (float) $invoice->total - $paid))
<div class="grid lg:grid-cols-3 gap-6">
<div class="lg:col-span-2 bg-white rounded-xl shadow p-8">
    <div class="flex justify-between items-start">
        <div>
            <div class="text-2xl font-bold">{{ \App\Models\Setting::get('company_name') }}</div>
            <div class="text-sm text-slate-500 whitespace-pre-line">{{ \App\Models\Setting::get('company_address') }}
{{ \App\Models\Setting::get('company_email') }} {{ \App\Models\Setting::get('company_phone') }}</div>
        </div>
        <div class="text-right">
            <div class="text-xl font-bold">INVOICE</div>
            <div class="text-slate-600">{{ $invoice->number }}</div>
            <div class="mt-1">@include('partials.status', ['s' => $invoice->isOverdue() ? 'overdue' : $invoice->status])</div>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-4 mt-8 text-sm">
        <div><div class="text-slate-500">Invoiced To</div><b>{{ $invoice->user->name }}</b><br>{{ $invoice->user->company }}<br>{{ $invoice->user->email }}<br>{{ $invoice->user->phone }}<br>{{ $invoice->user->address }}</div>
        <div class="text-right"><div><span class="text-slate-500">Invoice Date:</span> {{ $invoice->issue_date->format('d M Y') }}</div><div><span class="text-slate-500">Due Date:</span> {{ $invoice->due_date->format('d M Y') }}</div>@if($invoice->paid_at)<div><span class="text-slate-500">Paid:</span> {{ $invoice->paid_at->format('d M Y') }}</div>@endif</div>
    </div>
    <table class="w-full text-sm mt-8">
        <thead class="bg-slate-50"><tr><th class="p-3 text-left">Description</th><th class="p-3 text-right">Amount</th></tr></thead>
        <tbody>
        @foreach($invoice->items as $item)<tr class="border-t"><td class="p-3">{{ $item->description }}</td><td class="p-3 text-right">{{ $m($item->amount) }}</td></tr>@endforeach
        </tbody>
        <tfoot>
            <tr class="border-t font-semibold"><td class="p-3 text-right">Total</td><td class="p-3 text-right">{{ $m($invoice->total) }}</td></tr>
            <tr><td class="p-3 text-right text-slate-500">Paid</td><td class="p-3 text-right">{{ $m($paid) }}</td></tr>
            <tr class="text-lg font-bold"><td class="p-3 text-right">Balance Due</td><td class="p-3 text-right">{{ $m($balance) }}</td></tr>
        </tfoot>
    </table>
    @if($invoice->notes)<p class="text-sm text-slate-600 mt-4 whitespace-pre-line">{{ $invoice->notes }}</p>@endif
    @if($invoice->payments->isNotEmpty())
        <h3 class="font-semibold mt-8 mb-2">Transactions</h3>
        <table class="w-full text-sm">
            @foreach($invoice->payments as $p)
                <tr class="border-t"><td class="p-2">{{ $p->created_at->format('d M Y H:i') }}</td><td class="p-2">{{ strtoupper($p->gateway) }} {{ $p->note ? '('.$p->note.')' : '' }}</td><td class="p-2">{{ $p->trx_id }}</td><td class="p-2 text-right">{{ $m($p->amount) }}</td><td class="p-2 text-right">@include('partials.status', ['s' => $p->status])</td></tr>
            @endforeach
        </table>
    @endif
    <button onclick="window.print()" class="no-print mt-6 text-sm border rounded-lg px-4 py-2">প্রিন্ট / PDF</button>
</div>

<div class="no-print space-y-6">
@if($admin)
    @if($invoice->status === 'unpaid')
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-3">পেমেন্ট যোগ করুন</h3>
        <form method="POST" action="{{ route('admin.invoices.pay', $invoice) }}" class="space-y-3">@csrf
            <input name="amount" type="number" step="0.01" value="{{ $balance }}" class="w-full border rounded-lg px-3 py-2">
            <select name="method" class="w-full border rounded-lg px-3 py-2"><option>Cash</option><option>Bank</option><option>bKash</option><option>Nagad</option><option>Rocket</option></select>
            <input name="trx_id" placeholder="Transaction ID (ঐচ্ছিক)" class="w-full border rounded-lg px-3 py-2">
            <button class="w-full bg-emerald-600 text-white rounded-lg py-2 font-semibold">পেইড মার্ক করুন</button>
        </form>
        <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" class="mt-3" onsubmit="return confirm('ইনভয়েস বাতিল করবেন?')">@csrf<button class="w-full border border-rose-300 text-rose-700 rounded-lg py-2 text-sm">ইনভয়েস বাতিল</button></form>
    </div>
    @endif
    <a href="{{ route('admin.clients.show', $invoice->user) }}" class="block text-indigo-600 text-sm">&larr; ক্লায়েন্ট প্রোফাইল</a>
@elseif($invoice->status === 'unpaid' && $balance > 0)
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-4">অনলাইনে পেমেন্ট করুন ({{ $m($balance) }})</h3>
        @if(app(\App\Services\Gateways\BkashGateway::class)->enabled())
            <form method="POST" action="{{ route('client.pay.bkash', $invoice) }}">@csrf<button class="w-full bg-pink-600 hover:bg-pink-700 text-white rounded-lg py-3 font-semibold mb-3">bKash দিয়ে পে করুন</button></form>
        @endif
        @if(app(\App\Services\Gateways\SslcommerzGateway::class)->enabled())
            <form method="POST" action="{{ route('client.pay.ssl', $invoice) }}">@csrf<button class="w-full bg-sky-700 hover:bg-sky-800 text-white rounded-lg py-3 font-semibold">কার্ড / নগদ / রকেট (SSLCommerz)</button></form>
        @endif
    </div>
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-2">ম্যানুয়াল পেমেন্ট</h3>
        <p class="text-sm text-slate-600 whitespace-pre-line mb-4">{{ \App\Models\Setting::get('manual_payment_instructions') }}</p>
        <form method="POST" action="{{ route('client.pay.manual', $invoice) }}" class="space-y-3">@csrf
            <select name="method" class="w-full border rounded-lg px-3 py-2"><option>bKash</option><option>Nagad</option><option>Rocket</option><option>Bank</option></select>
            <input name="trx_id" required placeholder="Transaction ID" class="w-full border rounded-lg px-3 py-2">
            <input name="amount" type="number" step="0.01" required value="{{ $balance }}" class="w-full border rounded-lg px-3 py-2">
            <input name="note" placeholder="যে নম্বর থেকে পাঠিয়েছেন (ঐচ্ছিক)" class="w-full border rounded-lg px-3 py-2">
            <button class="w-full bg-slate-800 text-white rounded-lg py-2 font-semibold">তথ্য জমা দিন</button>
        </form>
    </div>
@endif
</div>
</div>
@endsection
