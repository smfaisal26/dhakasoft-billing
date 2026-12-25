@extends('layouts.app')
@section('title', 'আমার ক্লায়েন্ট')
@section('content')
<h1 class="text-2xl font-bold mb-6">আমার ক্লায়েন্ট (রিসেলার)</h1>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">আমার ব্যালান্স</div><div class="text-3xl font-bold text-indigo-700">{{ \App\Services\Sms\SmsMoney::format($user->sms_balance) }}</div></div>
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">ক্লায়েন্টদের কাছে আছে</div><div class="text-3xl font-bold">{{ \App\Services\Sms\SmsMoney::format((int) $held) }}</div></div>
    <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">মোট ক্লায়েন্ট</div><div class="text-3xl font-bold">{{ number_format($clients->total()) }}</div></div>
</div>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl shadow h-fit overflow-x-auto"><table class="w-full text-sm">
        <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th><th class="p-3">ফোন</th><th class="p-3 text-right">রেট</th><th class="p-3 text-right">ব্যালান্স</th><th class="p-3">SMS</th></tr></thead><tbody>
        @forelse($clients as $c)<tr class="border-t"><td class="p-3"><a class="text-indigo-600 font-medium" href="{{ route('client.sms.reseller.show', $c) }}">{{ $c->name }}</a><div class="text-xs text-slate-500">{{ $c->email }}</div></td><td class="p-3">{{ $c->phone }}</td><td class="p-3 text-right">{{ \App\Services\Sms\SmsRates::label($c, false) }}</td><td class="p-3 text-right font-semibold">{{ \App\Services\Sms\SmsMoney::format($c->sms_balance) }}</td><td class="p-3">@include('partials.status', ['s' => $c->sms_active ? 'active' : 'inactive'])</td></tr>
        @empty <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো ক্লায়েন্ট নেই।</td></tr> @endforelse</tbody></table>
        @if($clients->hasPages())<div class="p-4 border-t">{{ $clients->links() }}</div>@endif</div>
    <form method="POST" action="{{ route('client.sms.reseller.store') }}" class="bg-white rounded-xl shadow p-5 space-y-3 h-fit">@csrf
        <h2 class="font-semibold">নতুন ক্লায়েন্ট</h2>
        @foreach(['name' => ['নাম', 'text', true], 'email' => ['ইমেইল (লগইন)', 'email', true], 'phone' => ['ফোন', 'text', true], 'company' => ['কোম্পানি (ঐচ্ছিক)', 'text', false], 'password' => ['পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)', 'password', true]] as $k => [$l, $t, $r])
            <div><label for="r-{{ $k }}" class="block text-sm mb-1">{{ $l }}</label><input id="r-{{ $k }}" type="{{ $t }}" name="{{ $k }}" value="{{ $t === 'password' ? '' : old($k) }}" autocomplete="{{ $t === 'password' ? 'new-password' : 'off' }}" @required($r) class="w-full border rounded-lg px-3 py-2"></div>
        @endforeach
        @include('client.sms._reseller-rates')
        <p class="text-xs text-slate-500">ক্লায়েন্ট SMS পাঠালে আপনার রেটের চেয়ে বাড়তি টাকাটা লাভ হিসেবে আপনার ব্যালান্সে যোগ হয়।</p>
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">অ্যাকাউন্ট তৈরি</button></form>
</div>
@endsection
