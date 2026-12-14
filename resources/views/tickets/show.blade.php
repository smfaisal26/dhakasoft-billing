@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
@php($p = $admin ? 'admin.' : 'client.')
<div class="flex flex-wrap justify-between items-start gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">#{{ $ticket->id }} {{ $ticket->subject }}</h1>
        <div class="text-sm text-slate-500 mt-1">{{ ucfirst($ticket->department) }} &middot; {{ ucfirst($ticket->priority) }} @if($ticket->service) &middot; {{ $ticket->service->label() }} @endif @if($admin) &middot; <a class="text-indigo-600" href="{{ route('admin.clients.show', $ticket->user) }}">{{ $ticket->user->name }}</a> @endif</div>
    </div>
    <div class="flex items-center gap-3">@include('partials.status', ['s' => $ticket->status])
        @if($ticket->status !== 'closed')<form method="POST" action="{{ route($p.'tickets.close', $ticket) }}">@csrf<button class="text-sm border rounded-lg px-3 py-1.5">বন্ধ করুন</button></form>@endif
    </div>
</div>
<div class="space-y-4">
    @foreach($ticket->replies as $r)
        <div class="rounded-xl p-5 {{ $r->user->isAdmin() ? 'bg-indigo-50 border border-indigo-100' : 'bg-white shadow' }}">
            <div class="flex justify-between text-sm mb-2"><b>{{ $r->user->name }} @if($r->user->isAdmin())<span class="text-xs text-indigo-600">Staff</span>@endif</b><span class="text-slate-500">{{ $r->created_at->format('d M Y H:i') }}</span></div>
            <div class="whitespace-pre-line">{{ $r->message }}</div>
        </div>
    @endforeach
</div>
<form method="POST" action="{{ route($p.'tickets.reply', $ticket) }}" class="bg-white rounded-xl shadow p-5 mt-6 space-y-3">@csrf
    <textarea name="message" rows="5" required placeholder="রিপ্লাই লিখুন..." class="w-full border rounded-lg px-3 py-2"></textarea>
    <div class="flex items-center gap-4">
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2 font-semibold">রিপ্লাই পাঠান</button>
        @if($admin)<label class="text-sm flex items-center gap-2"><input type="checkbox" name="close" value="1"> রিপ্লাই দিয়ে বন্ধ করুন</label>@endif
    </div>
</form>
@endsection
