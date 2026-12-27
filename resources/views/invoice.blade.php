@extends('layouts.app')
@section('title', 'Invoice '.$invoice->number)
@section('content')
@php($m = fn ($v) => \App\Services\Billing::money($v))
@php($paid = $invoice->payments->where('status', 'completed')->sum('amount'))
@php($balance = max(0, (float) $invoice->total - $paid))
<div class="grid lg:grid-cols-3 gap-6">
<div class="lg:col-span-2 bg-white rounded-xl shadow p-8">
    <div class="flex justify-between items-start gap-4">
        <div>
            <img src="{{ asset('images/logo-tagline.png') }}" alt="{{ \App\Models\Setting::get('company_name') }}" width="704" height="204" class="w-56 h-auto mb-3">
            <div class="text-sm text-slate-500 whitespace-pre-line">{{ \App\Models\Setting::get('company_address') }}
{{ \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email') }} {{ \App\Models\Setting::get('company_phone') }}</div>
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
        <thead class="bg-slate-50"><tr><th class="py-3 px-1 sm:px-3 text-left">Description</th><th class="py-3 px-1 sm:px-3 text-right">Qty</th><th class="py-3 px-1 sm:px-3 text-right">Rate</th><th class="py-3 px-1 sm:px-3 text-right">Amount</th></tr></thead>
        <tbody>
        @foreach($invoice->items as $item)<tr class="border-t"><td class="py-3 px-1 sm:px-3 break-words">{{ $item->description }}</td><td class="py-3 px-1 sm:px-3 text-right">{{ $item->quantityLabel() }}</td><td class="py-3 px-1 sm:px-3 text-right">{{ $item->rateLabel() }}</td><td class="py-3 px-1 sm:px-3 text-right">{{ $m($item->amount) }}</td></tr>@endforeach
        </tbody>
        <tfoot>
            <tr class="border-t font-semibold"><td colspan="3" class="py-3 px-1 sm:px-3 text-right">Total</td><td class="py-3 px-1 sm:px-3 text-right">{{ $m($invoice->total) }}</td></tr>
            <tr><td colspan="3" class="py-3 px-1 sm:px-3 text-right text-slate-500">Paid</td><td class="py-3 px-1 sm:px-3 text-right">{{ $m($paid) }}</td></tr>
            <tr class="text-lg font-bold"><td colspan="3" class="py-3 px-1 sm:px-3 text-right">Balance Due</td><td class="py-3 px-1 sm:px-3 text-right">{{ $m($balance) }}</td></tr>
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
    <div class="no-print mt-6 flex flex-wrap gap-3 text-sm">
        @if($invoice->hasReceipt())<a href="{{ route($admin ? 'admin.invoices.receipt' : 'client.invoices.receipt', $invoice) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg px-4 py-2">মানি রিসিট</a>@endif
        <button onclick="window.print()" class="border rounded-lg px-4 py-2">প্রিন্ট / PDF</button>
    </div>
</div>

<div class="no-print space-y-6">
@if($admin)
    @if($invoice->status === 'unpaid' && $invoice->smsTopupAmount() > 0)
    <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 text-sm">পেইড হলে <b>{{ $m($invoice->smsTopupAmount()) }}</b> ক্লায়েন্টের SMS ব্যালান্সে যোগ হবে।</div>
    @endif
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
    @if(app(\App\Services\Gateways\BkashGateway::class)->enabled() || app(\App\Services\Gateways\SslcommerzGateway::class)->enabled())
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-4">অনলাইনে পেমেন্ট করুন ({{ $m($balance) }})</h3>
        @if(app(\App\Services\Gateways\BkashGateway::class)->enabled())
            <form method="POST" action="{{ route('client.pay.bkash', $invoice) }}">@csrf<button class="w-full bg-pink-600 hover:bg-pink-700 text-white rounded-lg py-3 font-semibold mb-3">bKash দিয়ে পে করুন</button></form>
        @endif
        @if(app(\App\Services\Gateways\SslcommerzGateway::class)->enabled())
            <form method="POST" action="{{ route('client.pay.ssl', $invoice) }}">@csrf<button class="w-full bg-sky-700 hover:bg-sky-800 text-white rounded-lg py-3 font-semibold">কার্ড / নগদ / রকেট (SSLCommerz)</button></form>
        @endif
    </div>
    @endif
    @php($manual = \App\Services\ManualPaymentMethods::available())
    @php($pendingManual = $invoice->payments->where('gateway', 'manual')->where('status', 'pending'))
    @if($pendingManual->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm">⏳ আপনার {{ $pendingManual->count() }}টি পেমেন্ট যাচাই হচ্ছে। সাধারণত কয়েক ঘণ্টার মধ্যে কনফার্ম করা হয়।</div>
    @endif
    @if($manual)
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-3">bKash / নগদ দিয়ে পেমেন্ট</h3>
        <div class="space-y-3 mb-4">
            @foreach($manual as $m)
                @if($m['key'] === 'bank')
                    <div class="rounded-lg border p-3"><div class="font-semibold mb-1">ব্যাংক ট্রান্সফার</div><div class="text-sm whitespace-pre-line">{{ \App\Models\Setting::get('bank_details') }}</div></div>
                @else
                    <div class="rounded-lg border p-3 flex items-center gap-3">
                        <span class="{{ $m['color'] }} text-white text-xs font-bold rounded px-2 py-1 w-16 text-center">{{ $m['label'] }}</span>
                        <div class="flex-1">
                            <div class="font-mono text-lg font-semibold">{{ $m['number'] }}</div>
                            <div class="text-xs text-slate-500">{{ $m['type'] }} &middot; অ্যাপ থেকে <b>{{ $m['action'] }}</b> করুন</div>
                        </div>
                        <button type="button" onclick="navigator.clipboard.writeText('{{ $m['number'] }}'); this.textContent='কপি হয়েছে'" class="text-xs border rounded px-2 py-1">কপি</button>
                    </div>
                @endif
            @endforeach
        </div>
        <ol class="text-sm text-slate-600 list-decimal pl-5 mb-4 space-y-1">
            <li>উপরের নম্বরে <b>{{ \App\Services\Billing::money($balance) }}</b> পাঠান</li>
            <li>মেসেজে পাওয়া Transaction ID নিচে দিন</li>
        </ol>
        @if(filled(\App\Models\Setting::get('manual_payment_instructions')))<p class="text-xs text-slate-500 whitespace-pre-line mb-4">{{ \App\Models\Setting::get('manual_payment_instructions') }}</p>@endif
        <form method="POST" action="{{ route('client.pay.manual', $invoice) }}" class="space-y-3">@csrf
            <select name="method" required class="w-full border rounded-lg px-3 py-2">@foreach($manual as $m)<option value="{{ $m['key'] }}" @selected(old('method') === $m['key'])>{{ $m['label'] }}</option>@endforeach</select>
            <input name="sender" required value="{{ old('sender') }}" placeholder="যে নম্বর থেকে পাঠিয়েছেন (01XXXXXXXXX)" class="w-full border rounded-lg px-3 py-2">
            <input name="trx_id" required value="{{ old('trx_id') }}" placeholder="Transaction ID (যেমন 9AB7CD12EF)" class="w-full border rounded-lg px-3 py-2 font-mono uppercase">
            <input name="amount" type="number" step="0.01" required value="{{ old('amount', $balance) }}" class="w-full border rounded-lg px-3 py-2">
            <button class="w-full bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg py-2.5 font-semibold">পেমেন্ট জমা দিন</button>
        </form>
    </div>
    @elseif(! app(\App\Services\Gateways\BkashGateway::class)->enabled() && ! app(\App\Services\Gateways\SslcommerzGateway::class)->enabled())
        <div class="bg-white rounded-xl shadow p-6 text-sm text-slate-600">পেমেন্টের জন্য সাপোর্ট টিকেট খুলুন বা আমাদের সাথে যোগাযোগ করুন।</div>
    @endif
@endif
</div>
</div>
@endsection
