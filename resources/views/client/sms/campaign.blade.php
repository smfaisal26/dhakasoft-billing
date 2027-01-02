@extends('layouts.app')
@section('title', $campaign->name)
@section('content')
@php($admin = $admin ?? false)
@php($n = fn ($s) => (int) ($counts[$s] ?? 0))
<div class="flex flex-wrap gap-3 justify-between items-start mb-6">
    <div><h1 class="text-2xl font-bold">{{ $campaign->name }} @include('client.sms._status', ['s' => $campaign->status])</h1>
        <div class="text-sm text-slate-500">@if($admin)<a class="text-indigo-600" href="{{ route(\App\Models\User::smsAdminRoute(), $campaign->user_id) }}">{{ $campaign->user->name }}</a> &middot; {{ $campaign->gateway?->name }} &middot; @endif{{ $campaign->sender ?: 'সাধারণ নম্বর' }} &middot; {{ $campaign->type === 'promotional' ? 'প্রচার' : 'তথ্য' }} &middot; {{ ($campaign->scheduled_at ?? $campaign->created_at)->format('d M Y, h:i A') }}</div></div>
    <div class="flex gap-2">
        @if($campaign->isOpen())<form method="POST" action="{{ route($admin ? 'admin.sms.campaigns.cancel' : 'client.sms.campaigns.cancel', $campaign) }}" onsubmit="return confirm('যেগুলো এখনো যায়নি সেগুলো বাতিল হবে আর টাকা ফেরত আসবে। বাতিল করবেন?')">@csrf<button class="border border-rose-300 text-rose-700 bg-white rounded-lg px-4 py-2 text-sm">বাতিল করুন</button></form>@endif
        @unless($admin)<a href="{{ route('client.sms.campaigns.export', $campaign) }}" class="border bg-white rounded-lg px-4 py-2 text-sm">CSV ডাউনলোড</a>@endunless
    </div>
</div>
@if($campaign->isOpen())
    <div class="bg-sky-50 border border-sky-200 rounded-xl p-4 mb-6 text-sm">
        @if($campaign->scheduled_at?->isFuture()) {{ $campaign->scheduled_at->format('d M Y, h:i A') }} সময়ে পাঠানো শুরু হবে।
        @elseif($campaign->type === 'promotional' && ! \App\Services\Sms\PromoWindow::isOpen()) প্রচারের SMS {{ \App\Services\Sms\PromoWindow::label() }} সময়ে যায়, তখন নিজে থেকেই পাঠানো হবে।
        @else SMS পর্যায়ক্রমে যাচ্ছে। অবস্থা দেখতে পেজটা রিফ্রেশ করুন। @endif
    </div>
@endif
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    @foreach([['মোট নম্বর', $campaign->total, ''], ['পাঠানো হয়েছে', $n('sent'), 'text-emerald-700'], ['অপেক্ষায়', $n('queued') + $n('sending'), 'text-amber-700'], ['ব্যর্থ / অনিশ্চিত', $n('failed') + $n('unknown'), 'text-rose-700'], ['খরচ', \App\Services\Sms\SmsMoney::format($campaign->cost), '']] as [$l, $v, $c])
        <div class="bg-white rounded-xl shadow p-4"><div class="text-sm text-slate-500">{{ $l }}</div><div class="text-2xl font-bold {{ $c }}">{{ is_int($v) ? number_format($v) : $v }}</div></div>
    @endforeach
</div>
<div class="bg-white rounded-xl shadow p-5 mb-6"><div class="text-sm text-slate-500 mb-1">মেসেজ</div><div class="whitespace-pre-line break-words">{{ $campaign->message }}</div></div>
<div class="bg-white rounded-xl shadow">
    <div class="flex flex-wrap gap-2 p-4 border-b text-sm">
        <a href="{{ request()->url() }}" class="rounded-full px-3 py-1 {{ request('status') ? 'bg-slate-100' : 'bg-indigo-600 text-white' }}">সব</a>
        @foreach($counts as $s => $c)<a href="{{ request()->url() }}?status={{ $s }}" class="rounded-full px-3 py-1 {{ request('status') === $s ? 'bg-indigo-600 text-white' : 'bg-slate-100' }}">{{ \App\Models\SmsMessage::STATUSES[$s] ?? $s }} ({{ number_format($c) }})</a>@endforeach
    </div>
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="bg-slate-50 text-left"><tr><th class="p-3">নম্বর</th><th class="p-3">স্ট্যাটাস</th><th class="p-3">SMS</th><th class="p-3">খরচ</th><th class="p-3">সময়</th></tr></thead>
        <tbody>@foreach($messages as $m)
            <tr class="border-t"><td class="p-3 font-mono">{{ $m->phone }}</td><td class="p-3">@include('client.sms._status', ['s' => $m->status])@if($m->error)<div class="text-xs text-slate-500 mt-1 break-words max-w-md">{{ $admin ? $m->error : ($m->status === 'failed' ? 'গেটওয়ে গ্রহণ করেনি, টাকা ফেরত দেওয়া হয়েছে' : 'গেটওয়ের উত্তর পাওয়া যায়নি, SMS গিয়ে থাকতে পারে') }}</div>@endif</td>
                <td class="p-3">{{ $m->parts }}</td><td class="p-3">{{ \App\Services\Sms\SmsMoney::format($m->cost) }}</td><td class="p-3 whitespace-nowrap">{{ $m->attempted_at?->format('d M, h:i:s A') }}</td></tr>
        @endforeach</tbody>
    </table></div>
    @if($messages->hasPages())<div class="p-4 border-t">{{ $messages->links() }}</div>@endif
</div>
@endsection
