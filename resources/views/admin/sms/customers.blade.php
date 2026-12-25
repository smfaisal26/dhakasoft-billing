@extends('layouts.app')
@section('title', 'SMS কাস্টমার')
@section('content')
<h1 class="text-2xl font-bold mb-6">SMS কাস্টমার ও রিসেলার</h1>
<form class="flex flex-wrap gap-2 mb-4"><input name="q" value="{{ request('q') }}" aria-label="খুঁজুন" placeholder="নাম, ইমেইল বা ফোন" class="flex-1 min-w-[180px] border rounded-lg px-3 py-2"><select name="role" aria-label="ধরন" class="border rounded-lg px-3 py-2"><option value="">সবাই</option><option value="reseller" @selected(request('role') === 'reseller')>শুধু রিসেলার</option></select><button class="bg-indigo-600 text-white rounded-lg px-5 py-2">খুঁজুন</button></form>
<div class="bg-white rounded-xl shadow overflow-x-auto"><table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th><th class="p-3">ধরন</th><th class="p-3 text-right">রেট</th><th class="p-3 text-right">ব্যালান্স</th><th class="p-3">SMS</th></tr></thead><tbody>
    @foreach($customers as $c)<tr class="border-t hover:bg-slate-50"><td class="p-3"><a class="text-indigo-600 font-medium" href="{{ route('admin.sms.customers.show', $c) }}">{{ $c->name }}</a><div class="text-xs text-slate-500">{{ $c->email }} {{ $c->phone }}</div></td>
        <td class="p-3">@if($c->isAdmin()) অ্যাডমিন @elseif($c->isSmsReseller()) <b class="text-indigo-700">রিসেলার</b> ({{ $c->sms_clients_count }} ক্লায়েন্ট) @elseif($c->smsParent) {{ $c->smsParent->name }}-এর ক্লায়েন্ট @else ক্লায়েন্ট @endif</td>
        <td class="p-3 text-right">{{ \App\Services\Sms\SmsRates::label($c, false) }}</td><td class="p-3 text-right font-semibold">{{ \App\Services\Sms\SmsMoney::format($c->sms_balance) }}</td><td class="p-3">@include('partials.status', ['s' => $c->sms_active ? 'active' : 'inactive'])</td></tr>@endforeach
    </tbody></table></div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
