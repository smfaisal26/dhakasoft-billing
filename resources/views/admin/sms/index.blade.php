@extends('layouts.app')
@section('title', 'BULK SMS')
@section('content')
<h1 class="text-2xl font-bold mb-6">BULK SMS</h1>
@if(! $gateway)<a href="{{ route('admin.sms.gateways.create') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ কোনো SMS গেটওয়ে বসানো নেই, তাই SMS যাবে না। API বসাতে এখানে চাপুন &rarr;</a>
@elseif($gateway->driver === 'test')<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ এখন টেস্ট মোড চলছে। ক্রেডিট কাটবে, কিন্তু আসল SMS যাবে না।</div>@endif
@foreach($paused as $g)<a href="{{ route('admin.sms.gateways') }}" class="block bg-rose-50 border border-rose-200 rounded-xl p-4 mb-4">⛔ {{ $g->name }} থেমে আছে: {{ $g->paused_reason }} &rarr;</a>@endforeach
@if(\App\Models\Setting::get('sms_enabled') !== '1')<a href="{{ route('admin.sms.settings') }}" class="block bg-sky-50 border border-sky-200 rounded-xl p-4 mb-4">ক্লায়েন্টরা এখনো BULK SMS মেনু দেখছে না। প্রস্তুত হলে সেটিংস থেকে চালু করুন &rarr;</a>@endif
@if($stats['pending_senders'])<a href="{{ route('admin.sms.senders') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">{{ $stats['pending_senders'] }}টি Sender ID অনুমোদনের অপেক্ষায় &rarr;</a>@endif
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 my-6">
    @foreach([['এই মাসে SMS বিক্রি', \App\Services\Billing::money($stats['sales_month']), 'text-emerald-700'], ['আজ পাঠানো', number_format($stats['today']), ''], ['এই মাসে পাঠানো', number_format($stats['month']), ''], ['আজ ব্যর্থ / অনিশ্চিত', number_format($stats['failed_today']), 'text-rose-700'], ['অপেক্ষায়', number_format($stats['queued']), 'text-amber-700'], ['কাস্টমারদের কাছে জমা ক্রেডিট', number_format($stats['held']), 'text-indigo-700']] as [$l, $v, $c])
        <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">{{ $l }}</div><div class="text-2xl font-bold {{ $c }}">{{ $v }}</div></div>
    @endforeach
</div>
<div class="bg-white rounded-xl shadow"><div class="flex justify-between p-5 border-b"><h2 class="font-semibold">সাম্প্রতিক ক্যাম্পেইন</h2><a class="text-sm text-indigo-600" href="{{ route('admin.sms.campaigns') }}">সব দেখুন</a></div>@include('client.sms._campaigns', ['admin' => true])</div>
@endsection
