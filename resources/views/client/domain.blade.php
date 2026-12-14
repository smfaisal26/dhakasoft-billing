@extends('layouts.app')
@section('title', $domain->domain)
@section('content')
<h1 class="text-2xl font-bold mb-6">{{ $domain->domain }} @include('partials.status', ['s' => $domain->status])</h1>
<div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl shadow p-6 space-y-2 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">রেজিস্ট্রেশন</span><span>{{ $domain->registration_date?->format('d M Y') ?? '-' }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">মেয়াদ শেষ</span><span>{{ $domain->expiry_date?->format('d M Y') ?? '-' }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">রিনিউ খরচ</span><span>{{ \App\Services\Billing::money($domain->recurring_amount) }}/বছর</span></div>
        <div class="flex justify-between items-center"><span class="text-slate-500">অটো রিনিউ</span>
            <form method="POST" action="{{ route('client.domains.autorenew', $domain) }}">@csrf<button class="border rounded px-3 py-1">{{ $domain->auto_renew ? 'চালু (বন্ধ করুন)' : 'বন্ধ (চালু করুন)' }}</button></form></div>
        @if($domain->status === 'active')
            <form method="POST" action="{{ route('client.domains.epp', $domain) }}" class="pt-4">@csrf<button class="text-indigo-600">EPP / ট্রান্সফার কোড ইমেইলে পাঠান &rarr;</button></form>
        @endif
        <h3 class="font-semibold pt-4">ইনভয়েস</h3>
        @foreach($domain->invoiceItems->sortByDesc('id') as $item)
            <a href="{{ route('client.invoices.show', $item->invoice) }}" class="flex justify-between py-1 border-t"><span>{{ $item->invoice->number }}</span><span>{{ \App\Services\Billing::money($item->amount) }} @include('partials.status', ['s' => $item->invoice->status])</span></a>
        @endforeach
    </div>
    <div class="bg-white rounded-xl shadow p-6">
        <h2 class="font-semibold mb-3">নেমসার্ভার</h2>
        @php($ns = $domain->nameservers ?: $defaultNs)
        @if($domain->status === 'active')
            <form method="POST" action="{{ route('client.domains.nameservers', $domain) }}" class="space-y-2">@csrf
                @for($i = 0; $i < 4; $i++)
                    <input name="ns[]" value="{{ old("ns.$i", $ns[$i] ?? '') }}" placeholder="ns{{ $i + 1 }}.example.com {{ $i > 1 ? '(ঐচ্ছিক)' : '' }}" class="w-full border rounded-lg px-3 py-2 font-mono text-sm">
                @endfor
                <button class="bg-indigo-600 text-white rounded-lg px-5 py-2 font-semibold">নেমসার্ভার সেভ</button>
            </form>
            @if($defaultNs)<p class="text-xs text-slate-500 mt-3">আমাদের হোস্টিং ব্যবহার করলে: {{ implode(', ', $defaultNs) }}</p>@endif
        @else
            <p class="text-sm text-slate-500">ডোমেইন চালু হলে নেমসার্ভার বদলাতে পারবেন।</p>
        @endif
    </div>
</div>
@endsection
