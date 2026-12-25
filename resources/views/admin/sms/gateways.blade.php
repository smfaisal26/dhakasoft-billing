@extends('layouts.app')
@section('title', 'SMS গেটওয়ে')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">SMS গেটওয়ে / API</h1><a href="{{ route('admin.sms.gateways.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ API বসান</a></div>
<div class="space-y-4">
@forelse($gateways as $g)
    <div class="bg-white rounded-xl shadow p-5">
        <div class="flex flex-wrap justify-between gap-3"><div><a href="{{ route('admin.sms.gateways.edit', $g) }}" class="text-lg font-semibold text-indigo-600">{{ $g->name }}</a> @if($g->is_default)<span class="text-xs bg-indigo-100 text-indigo-800 rounded-full px-2 py-0.5">ডিফল্ট</span>@endif @include('partials.status', ['s' => $g->active ? 'active' : 'inactive'])<div class="text-sm text-slate-500">{{ \App\Models\SmsGateway::DRIVERS[$g->driver] }} @if($g->default_sender)&middot; Sender: {{ $g->default_sender }}@endif</div></div><a href="{{ route('admin.sms.gateways.edit', $g) }}" class="border rounded-lg px-4 py-2 text-sm h-fit">এডিট</a></div>
        @if($g->paused_reason)<form method="POST" action="{{ route('admin.sms.gateways.resume', $g) }}" class="bg-rose-50 border border-rose-200 rounded-lg p-3 mt-3 flex flex-wrap justify-between items-center gap-2 text-sm">@csrf<span>⛔ পাঠানো থেমে আছে: {{ $g->paused_reason }}</span><button class="bg-rose-600 text-white rounded-lg px-4 py-1.5 font-semibold">আবার চালু করুন</button></form>@endif
        <div class="flex flex-wrap gap-2 mt-4"><form method="POST" action="{{ route('admin.sms.gateways.test', $g) }}" class="flex gap-2">@csrf<input name="phone" required aria-label="টেস্ট নম্বর" placeholder="01XXXXXXXXX" class="border rounded-lg px-3 py-2 text-sm w-40"><button class="border rounded-lg px-4 py-2 text-sm">টেস্ট SMS</button></form>@if(in_array($g->driver, ['bulksmsbd', 'alpha']))<form method="POST" action="{{ route('admin.sms.gateways.balance', $g) }}">@csrf<button class="border rounded-lg px-4 py-2 text-sm">ব্যালান্স দেখুন</button></form>@endif</div>
    </div>
@empty <p class="bg-white rounded-xl shadow p-6 text-center text-slate-500">এখনো কোনো API বসানো হয়নি।</p> @endforelse
</div>
@endsection
