@extends('layouts.app')
@section('title', 'Sender ID')
@section('content')
<h1 class="text-2xl font-bold mb-6">Sender ID (ব্র্যান্ড নাম)</h1>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl shadow h-fit">
        @forelse($senders as $s)
            <div class="flex justify-between gap-4 p-4 border-t first:border-0"><div><b>{{ $s->sender }}</b><div class="text-sm text-slate-500">{{ $s->purpose }}</div>@if($s->admin_note)<div class="text-sm text-amber-700">নোট: {{ $s->admin_note }}</div>@endif</div><div>@include('client.sms._status', ['s' => $s->status])</div></div>
        @empty <p class="p-6 text-center text-slate-500">কোনো Sender ID নেই। আবেদন না করলেও সাধারণ নম্বর থেকে SMS পাঠানো যাবে।</p> @endforelse
    </div>
    <form method="POST" action="{{ route('client.sms.senders.store') }}" class="bg-white rounded-xl shadow p-5 space-y-3 h-fit">@csrf
        <h2 class="font-semibold">নতুন আবেদন</h2>
        <label for="s-name" class="block text-sm">নাম (৩-১১ ইংরেজি অক্ষর)</label><input id="s-name" name="sender" value="{{ old('sender') }}" required minlength="3" maxlength="11" placeholder="DHAKA SOFT" class="w-full border rounded-lg px-3 py-2">
        <label for="s-purpose" class="block text-sm">প্রতিষ্ঠানের নাম ও কী কাজে লাগবে</label><textarea id="s-purpose" name="purpose" rows="3" required maxlength="500" class="w-full border rounded-lg px-3 py-2">{{ old('purpose') }}</textarea>
        <p class="text-xs text-slate-500">ব্র্যান্ড নামে প্রতি SMS-এ {{ \App\Services\Sms\CampaignBuilder::creditsPerPart('A') }} ক্রেডিট লাগে।</p>
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">আবেদন করুন</button></form>
</div>
@endsection
