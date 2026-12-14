@extends('layouts.app')
@section('title', $service->label())
@section('content')
<h1 class="text-2xl font-bold mb-1">{{ $service->label() }}</h1>
<a href="{{ route('admin.clients.show', $service->user) }}" class="text-sm text-indigo-600">{{ $service->user->name }}</a>
<div class="grid lg:grid-cols-2 gap-6 mt-6">
    <form method="POST" action="{{ route('admin.services.update', $service) }}" class="bg-white rounded-xl shadow p-6 space-y-4">@csrf
        <div><label class="block text-sm mb-1">ডোমেইন</label><input name="domain" value="{{ old('domain', $service->domain) }}" class="w-full border rounded-lg px-3 py-2"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm mb-1">সাইকেল</label><select name="billing_cycle" class="w-full border rounded-lg px-3 py-2">@foreach(['monthly', 'yearly'] as $c)<option @selected($service->billing_cycle === $c)>{{ $c }}</option>@endforeach</select></div>
            <div><label class="block text-sm mb-1">রিকারিং দাম</label><input name="price" type="number" step="0.01" value="{{ old('price', $service->price) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">স্ট্যাটাস</label><select name="status" class="w-full border rounded-lg px-3 py-2">@foreach(['pending', 'active', 'suspended', 'cancelled'] as $c)<option @selected($service->status === $c)>{{ $c }}</option>@endforeach</select></div>
            <div><label class="block text-sm mb-1">পরবর্তী ডিউ</label><input name="next_due_date" type="date" value="{{ old('next_due_date', $service->next_due_date?->toDateString()) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div><label class="block text-sm mb-1">অ্যাডমিন নোট (cPanel ইউজারনেম ইত্যাদি)</label><textarea name="admin_notes" rows="4" class="w-full border rounded-lg px-3 py-2">{{ old('admin_notes', $service->admin_notes) }}</textarea></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    <div class="space-y-6">
    @if($service->product->module === 'cpanel')
    <div class="bg-white rounded-xl shadow p-6">
        <h2 class="font-semibold mb-3">cPanel অ্যাকাউন্ট</h2>
        <div class="text-sm space-y-1 mb-4">
            <div><span class="text-slate-500">সার্ভার:</span> {{ $service->server?->name ?? '-' }}</div>
            <div><span class="text-slate-500">ইউজারনেম:</span> <span class="font-mono">{{ $service->username ?? '-' }}</span></div>
            <div><span class="text-slate-500">পাসওয়ার্ড:</span> <span class="font-mono">{{ $service->cpanelPassword() ?? '-' }}</span></div>
            <div><span class="text-slate-500">প্যাকেজ:</span> {{ $service->product->package_name ?: 'default' }}</div>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach(['create' => ['অ্যাকাউন্ট তৈরি', 'bg-emerald-600'], 'suspend' => ['সাসপেন্ড', 'bg-amber-600'], 'unsuspend' => ['আনসাসপেন্ড', 'bg-sky-600'], 'change_package' => ['প্যাকেজ বদল', 'bg-slate-600'], 'reset_password' => ['পাসওয়ার্ড রিসেট', 'bg-slate-600'], 'welcome' => ['ওয়েলকাম ইমেইল', 'bg-indigo-600'], 'terminate' => ['টার্মিনেট', 'bg-rose-700']] as $act => [$label, $color])
                <form method="POST" action="{{ route('admin.services.module', $service) }}" @if($act === 'terminate') onsubmit="return confirm('সার্ভার থেকে অ্যাকাউন্ট ও সব ফাইল মুছে যাবে। নিশ্চিত?')" @endif>@csrf<input type="hidden" name="action" value="{{ $act }}"><button class="{{ $color }} text-white rounded px-3 py-1.5 text-xs font-semibold">{{ $label }}</button></form>
            @endforeach
        </div>
        @if($service->provision_log)<pre class="mt-4 bg-slate-900 text-slate-100 text-xs rounded-lg p-3 overflow-x-auto max-h-60">{{ $service->provision_log }}</pre>@endif
    </div>
    @endif
    <div class="bg-white rounded-xl shadow p-6">
        <h2 class="font-semibold mb-3">ইনভয়েস ইতিহাস</h2>
        @foreach($service->invoiceItems->sortByDesc('id') as $item)
            <a href="{{ route('admin.invoices.show', $item->invoice) }}" class="flex justify-between py-2 border-t text-sm"><span>{{ $item->invoice->number }} <span class="text-slate-500">{{ $item->period_start?->format('d/m/y') }} - {{ $item->period_end?->format('d/m/y') }}</span></span><span>{{ \App\Services\Billing::money($item->amount) }} @include('partials.status', ['s' => $item->invoice->status])</span></a>
        @endforeach
    </div>
    </div>
</div>
@endsection
