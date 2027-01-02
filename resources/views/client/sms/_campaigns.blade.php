@php($admin = $admin ?? false)
<div class="overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">ক্যাম্পেইন</th>@if($admin)<th class="p-3">কাস্টমার</th>@endif<th class="p-3">নম্বর</th><th class="p-3">গেছে</th><th class="p-3">ব্যর্থ</th><th class="p-3">খরচ</th><th class="p-3">সময়</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($campaigns as $c)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600 font-medium" href="{{ route($admin ? 'admin.sms.campaigns.show' : 'client.sms.campaigns.show', $c) }}">{{ $c->name }}</a><div class="text-xs text-slate-500 truncate max-w-[240px]">{{ $c->message }}</div></td>
            @if($admin)<td class="p-3"><a class="text-indigo-600" href="{{ route(\App\Models\User::smsAdminRoute(), $c->user_id) }}">{{ $c->user->name }}</a></td>@endif
            <td class="p-3 whitespace-nowrap"><span class="font-mono">{{ $c->firstMessage?->phone ?? '-' }}</span>@if($c->total > 1)<div class="text-xs"><a class="text-indigo-600" href="{{ route($admin ? 'admin.sms.campaigns.show' : 'client.sms.campaigns.show', $c) }}">আরও {{ number_format($c->total - 1) }}টি নম্বর দেখুন</a></div>@endif</td>
            <td class="p-3 text-emerald-700">{{ number_format($c->sent_count) }}</td>
            <td class="p-3 {{ $c->failed_count ? 'text-rose-700' : 'text-slate-400' }}">{{ number_format($c->failed_count) }}</td>
            <td class="p-3">{{ \App\Services\Sms\SmsMoney::format($c->cost) }}</td>
            <td class="p-3 whitespace-nowrap">{{ ($c->scheduled_at ?? $c->created_at)->format('d M, h:i A') }}@if($c->scheduled_at?->isFuture())<div class="text-xs text-indigo-600">শিডিউল করা</div>@endif</td>
            <td class="p-3">@include('client.sms._status', ['s' => $c->status])</td>
        </tr>
    @empty
        <tr><td colspan="8" class="p-6 text-center text-slate-500">এখনো কোনো SMS পাঠানো হয়নি।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
