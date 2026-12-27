@extends('layouts.app')
@section('title', $domain->domain)
@section('content')
<h1 class="text-2xl font-bold mb-1">{{ $domain->domain }} @include('partials.status', ['s' => $domain->status])</h1>
<a href="{{ route('admin.clients.show', $domain->user) }}" class="text-sm text-indigo-600">{{ $domain->user->name }}</a>
<div class="grid lg:grid-cols-2 gap-6 mt-6">
    <form method="POST" action="{{ route('admin.domains.update', $domain) }}" class="bg-white rounded-xl shadow p-6 space-y-4">@csrf
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm mb-1">স্ট্যাটাস</label><select name="status" class="w-full border rounded-lg px-3 py-2">@foreach(['pending', 'active', 'expired', 'failed', 'cancelled'] as $st)<option @selected($domain->status === $st)>{{ $st }}</option>@endforeach</select></div>
            <div><label class="block text-sm mb-1">রিনিউ দাম/বছর</label><input name="custom_renew_price" type="number" step="0.01" min="1" value="{{ old('custom_renew_price', $domain->custom_renew_price) }}" placeholder="{{ $domain->listRenewPrice() }}" class="w-full border rounded-lg px-3 py-2"><p class="text-xs text-slate-500 mt-1">খালি রাখলে TLD তালিকার দাম ({{ \App\Services\Billing::money($domain->listRenewPrice()) }}) ধরা হবে।</p></div>
            <div><label class="block text-sm mb-1">রেজিস্ট্রেশন তারিখ</label><input name="registration_date" type="date" value="{{ $domain->registration_date?->toDateString() }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">মেয়াদ শেষ</label><input name="expiry_date" type="date" value="{{ $domain->expiry_date?->toDateString() }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">রেজিস্ট্রার</label><input name="registrar" value="{{ $domain->registrar }}" placeholder="logicboxes / manual" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">রেজিস্ট্রার অর্ডার ID</label><input name="registrar_order_id" value="{{ $domain->registrar_order_id }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="auto_renew" value="1" @checked($domain->auto_renew)> অটো রিনিউ ইনভয়েস</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="auto_register" value="1" @checked($domain->auto_register)> রেজিস্ট্রার API দিয়ে অটো রেজিস্টার/রিনিউ</label>
        <p class="text-xs text-slate-500">হাতে রেজিস্টার করলে: স্ট্যাটাস active আর মেয়াদ শেষের তারিখ দিয়ে সেভ করুন।</p>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="font-semibold mb-3">রেজিস্ট্রার অ্যাকশন</h2>
            @if($registrarEnabled)
                <div class="flex flex-wrap gap-2 items-center">
                    @foreach(array_filter(['register' => ['রেজিস্টার', 'bg-emerald-600'], 'renew' => ['রিনিউ', 'bg-sky-600'], 'sync' => ['সিঙ্ক', 'bg-slate-600']], fn ($act) => $canRegister || $act === 'sync', ARRAY_FILTER_USE_KEY) as $act => [$label, $color])
                        <form method="POST" action="{{ route('admin.domains.action', $domain) }}" class="flex gap-1" @if($act !== 'sync') onsubmit="return confirm('রেজিস্ট্রার অ্যাকাউন্ট থেকে টাকা কাটবে। নিশ্চিত?')" @endif>@csrf<input type="hidden" name="action" value="{{ $act }}">
                            @if($act !== 'sync')<select name="years" class="border rounded px-1 text-xs">@for($y = 1; $y <= 5; $y++)<option>{{ $y }}</option>@endfor</select>@endif
                            <button class="{{ $color }} text-white rounded px-3 py-1.5 text-xs font-semibold">{{ $label }}</button></form>
                    @endforeach
                </div>
                @unless($canRegister)
                    <p class="text-sm text-slate-500 mt-3">{{ $registrarName }} API দিয়ে কেনা/রিনিউ হয় না। ডোমেইনটা {{ $registrarName }}-এ কিনে বাম পাশে স্ট্যাটাস active ও মেয়াদ দিন। ক্লায়েন্ট রিনিউ পেমেন্ট করলে রেজিস্ট্রারের auto-renew চালু হবে, বাকি থাকলে মেয়াদের ৭ দিন আগে বন্ধ হবে।</p>
                    <p class="text-sm mt-1"><span class="text-slate-500">রেজিস্ট্রার auto-renew:</span> {{ $domain->registrar_auto_renew === null ? '-' : ($domain->registrar_auto_renew ? 'চালু' : 'বন্ধ') }}</p>
                @endunless
            @else
                <p class="text-sm text-slate-500">রেজিস্ট্রার API কনফিগার করা নেই। ডোমেইন হাতে রেজিস্টার করে বাম পাশের ফর্মে তথ্য দিন।</p>
            @endif
            <div class="text-sm mt-4"><span class="text-slate-500">নেমসার্ভার:</span> <span class="font-mono">{{ implode(', ', $domain->nameservers ?? []) ?: '-' }}</span></div>
            @if($domain->registrar_log)<pre class="mt-4 bg-slate-900 text-slate-100 text-xs rounded-lg p-3 overflow-x-auto max-h-60">{{ $domain->registrar_log }}</pre>@endif
        </div>
        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="font-semibold mb-3">ইনভয়েস</h2>
            @foreach($domain->invoiceItems->sortByDesc('id') as $item)
                <a href="{{ route('admin.invoices.show', $item->invoice) }}" class="flex justify-between py-2 border-t text-sm"><span>{{ $item->invoice->number }} <span class="text-slate-500">{{ $item->domain_action }}</span></span><span>{{ \App\Services\Billing::money($item->amount) }} @include('partials.status', ['s' => $item->invoice->status])</span></a>
            @endforeach
        </div>
    </div>
</div>
@endsection
