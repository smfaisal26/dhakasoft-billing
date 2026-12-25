@extends('layouts.app')
@section('title', 'SMS ব্লকলিস্ট')
@section('content')
<h1 class="text-2xl font-bold mb-6">ব্লকলিস্ট (সবার জন্য)</h1>
<div class="grid lg:grid-cols-3 gap-6"><div class="lg:col-span-2 bg-white rounded-xl shadow h-fit">
    @forelse($blocks as $b)<form method="POST" action="{{ route('admin.sms.blocks.delete', $b) }}" class="flex justify-between gap-3 p-3 border-t first:border-0 text-sm">@csrf<span class="font-mono">{{ $b->phone }}</span><span class="flex-1 text-slate-500">{{ $b->reason }}</span><button class="text-rose-600">সরান</button></form>@empty <p class="p-6 text-center text-slate-500">কোনো নম্বর ব্লক করা নেই।</p> @endforelse
    @if($blocks->hasPages())<div class="p-4 border-t">{{ $blocks->links() }}</div>@endif</div>
    <form method="POST" action="{{ route('admin.sms.blocks.store') }}" class="bg-white rounded-xl shadow p-5 space-y-3 h-fit">@csrf<label for="phones" class="font-semibold block">নম্বর ব্লক করুন</label><textarea id="phones" name="phones" rows="4" required placeholder="01712345678, 01812345678" class="w-full border rounded-lg px-3 py-2 font-mono text-sm"></textarea><input name="reason" maxlength="150" aria-label="কারণ" placeholder="কারণ (ঐচ্ছিক)" class="w-full border rounded-lg px-3 py-2"><p class="text-xs text-slate-500">কোনো কাস্টমারই এই নম্বরে SMS পাঠাতে পারবে না।</p><button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">ব্লক করুন</button></form></div>
@endsection
