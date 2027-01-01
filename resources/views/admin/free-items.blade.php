@extends('layouts.app')
@section('title', 'ফ্রি')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-2"><h1 class="text-2xl font-bold">ফ্রি সার্ভিস ও ডাউনলোড</h1><a href="{{ \App\Services\WebsiteSeo::freeUrl() }}" target="_blank" class="text-indigo-600 text-sm">ওয়েবসাইটে দেখুন ↗</a></div>
<p class="mb-6 text-sm text-slate-600">এখানে যা যোগ করবেন তা ওয়েবসাইটের Free পেজে দেখাবে। কোনো ভাগে কিছু না থাকলে সেই ভাগটা দেখাবে না।</p>
@foreach(['service' => ['ফ্রি সার্ভিস', '+ সার্ভিস যোগ করুন'], 'download' => ['ফ্রি ডাউনলোড', '+ ফাইল আপলোড করুন']] as $type => [$heading, $button])
<section class="mb-8">
    <div class="flex justify-between items-center gap-3 mb-3"><h2 class="text-lg font-bold">{{ $heading }}</h2><a href="{{ route('admin.free.create', ['type' => $type]) }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">{{ $button }}</a></div>
    <div class="bg-white rounded-xl shadow divide-y">
        @forelse($items[$type] ?? [] as $item)
        <div class="p-4 flex flex-wrap items-center gap-x-4 gap-y-2">
            <div class="flex-1 min-w-[12rem]"><a class="text-indigo-600 font-semibold" href="{{ route('admin.free.edit', $item) }}">{{ $item->title }}</a>@if($item->file)<div class="text-xs text-slate-500 break-all">{{ $item->file_name }} ({{ $item->fileLabel() }})</div>@endif</div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $item->active ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $item->active ? 'ওয়েবসাইটে আছে' : 'লুকানো' }}</span>
        </div>
        @empty
        <p class="p-6 text-center text-slate-500 text-sm">এখনো কিছু যোগ করা হয়নি।</p>
        @endforelse
    </div>
</section>
@endforeach
@endsection
