@extends('layouts.app')
@section('title', config('app.sms_only') ? 'ড্যাশবোর্ড' : 'BULK SMS')
@section('content')
<h1 class="text-2xl font-bold mb-6">{{ config('app.sms_only') ? 'ড্যাশবোর্ড' : 'BULK SMS' }}</h1>
@if(! $gateway)<a href="{{ route('admin.sms.gateways.create') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ কোনো SMS গেটওয়ে বসানো নেই, তাই SMS যাবে না। API বসাতে এখানে চাপুন &rarr;</a>
@elseif($gateway->driver === 'test')<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ এখন টেস্ট মোড চলছে। টাকা কাটবে, কিন্তু আসল SMS যাবে না।</div>@endif
@foreach($paused as $g)<a href="{{ route('admin.sms.gateways') }}" class="block bg-rose-50 border border-rose-200 rounded-xl p-4 mb-4">⛔ {{ $g->name }} থেমে আছে: {{ $g->paused_reason }} &rarr;</a>@endforeach
@if(\App\Models\Setting::get('sms_enabled') !== '1')<a href="{{ route('admin.sms.settings') }}" class="block bg-sky-50 border border-sky-200 rounded-xl p-4 mb-4">BULK SMS মেনু এখনো সবার জন্য চালু নেই। প্রস্তুত হলে সেটিংস থেকে চালু করুন &rarr;</a>@endif
@if(! \App\Services\Sms\SmsRates::default('client', false) || ! \App\Services\Sms\SmsRates::default('reseller', false))<a href="{{ route('admin.sms.settings') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ ক্লায়েন্ট বা রিসেলারের SMS রেট বসানো নেই। রেট না বসালে SMS পাঠানো যাবে না &rarr;</a>@endif
@if($stats['pending_senders'])<a href="{{ route('admin.sms.senders') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">{{ $stats['pending_senders'] }}টি Sender ID অনুমোদনের অপেক্ষায় &rarr;</a>@endif
@if($stats['pending_payments'])<a href="{{ route('admin.payments', ['status' => 'pending', 'gateway' => 'manual']) }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">⚠️ {{ $stats['pending_payments'] }}টি ম্যানুয়াল পেমেন্ট যাচাইয়ের অপেক্ষায় &rarr;</a>@endif
@if($stats['open_tickets'])<a href="{{ route('admin.tickets') }}" class="block bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">{{ $stats['open_tickets'] }}টি টিকেট উত্তরের অপেক্ষায় &rarr;</a>@endif
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 my-6">
    @foreach([['এই মাসে ইনভয়েসে টাকা যোগ', \App\Services\Billing::money($stats['topup_month']), 'text-emerald-700'], ['আজ পাঠানো', number_format($stats['today']), ''], ['এই মাসে পাঠানো', number_format($stats['month']), ''], ['আজ ব্যর্থ / অনিশ্চিত', number_format($stats['failed_today']), 'text-rose-700'], ['অপেক্ষায়', number_format($stats['queued']), 'text-amber-700'], ['কাস্টমারদের মোট ব্যালান্স', \App\Services\Sms\SmsMoney::format((int) $stats['held']), 'text-indigo-700']] as [$l, $v, $c])
        <div class="bg-white rounded-xl shadow p-5"><div class="text-sm text-slate-500">{{ $l }}</div><div class="text-2xl font-bold {{ $c }}">{{ $v }}</div></div>
    @endforeach
</div>
<div class="bg-white rounded-xl shadow"><div class="flex justify-between p-5 border-b"><h2 class="font-semibold">সাম্প্রতিক ক্যাম্পেইন</h2><a class="text-sm text-indigo-600" href="{{ route('admin.sms.campaigns') }}">সব দেখুন</a></div>@include('client.sms._campaigns', ['admin' => true])</div>
@endsection
