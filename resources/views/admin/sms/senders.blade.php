@extends('layouts.app')
@section('title', 'Sender ID')
@section('content')
<h1 class="text-2xl font-bold mb-2">Sender ID আবেদন</h1><p class="text-sm text-slate-500 mb-6">আগে আপনার গেটওয়ে কোম্পানি থেকে নামটা অনুমোদন করান, তারপর এখানে অনুমোদন দিন।</p>
<div class="space-y-4">
@forelse($senders as $s)
    <div class="bg-white rounded-xl shadow p-5"><div class="flex flex-wrap justify-between gap-2 mb-3"><div><b class="text-lg">{{ $s->sender }}</b> @include('client.sms._status', ['s' => $s->status])<div class="text-sm"><a class="text-indigo-600" href="{{ route(\App\Models\User::smsAdminRoute(), $s->user_id) }}">{{ $s->user->name }}</a> &middot; {{ $s->created_at->format('d M Y') }}</div><div class="text-sm text-slate-600">{{ $s->purpose }}</div></div></div>
        <form method="POST" action="{{ route('admin.sms.senders.update', $s) }}" class="flex flex-wrap gap-2">@csrf<select name="gateway_id" aria-label="গেটওয়ে" class="border rounded-lg px-3 py-2 text-sm"><option value="">ডিফল্ট গেটওয়ে</option>@foreach($gateways as $g)<option value="{{ $g->id }}" @selected($s->gateway_id === $g->id)>{{ $g->name }}</option>@endforeach</select><input name="admin_note" value="{{ $s->admin_note }}" aria-label="নোট" placeholder="নোট (কাস্টমার দেখবে)" class="flex-1 min-w-[160px] border rounded-lg px-3 py-2 text-sm"><button name="status" value="approved" class="bg-emerald-600 text-white rounded-lg px-4 py-2 text-sm font-semibold">অনুমোদন</button><button name="status" value="rejected" class="border border-rose-300 text-rose-700 rounded-lg px-4 py-2 text-sm">বাতিল</button></form></div>
@empty <p class="bg-white rounded-xl shadow p-6 text-center text-slate-500">কোনো আবেদন নেই।</p> @endforelse
</div><div class="mt-4">{{ $senders->links() }}</div>
@endsection
