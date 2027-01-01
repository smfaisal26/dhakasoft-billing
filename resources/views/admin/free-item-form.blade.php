@extends('layouts.app')
@section('title', 'ফ্রি')
@section('content')
@php($isDownload = old('type', $item->type) === \App\Models\FreeItem::DOWNLOAD)
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-5 sm:p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $isDownload ? 'ফ্রি ডাউনলোড' : 'ফ্রি সার্ভিস' }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.free.update', $item) : route('admin.free.store') }}" class="space-y-5">@csrf
        @unless($item->exists)<input type="hidden" name="type" value="{{ $isDownload ? 'download' : 'service' }}">@endunless
        <div><label for="title" class="block text-sm mb-1">নাম</label><input id="title" name="title" value="{{ old('title', $item->title) }}" required maxlength="150" class="w-full border rounded-lg px-3 py-2"></div>
        <div><label for="description" class="block text-sm mb-1">ছোট বিবরণ</label><textarea id="description" name="description" rows="3" maxlength="500" class="w-full border rounded-lg px-3 py-2">{{ old('description', $item->description) }}</textarea><p class="text-xs text-slate-500">ওয়েবসাইটটা ইংরেজিতে, তাই নাম ও বিবরণ ইংরেজিতে দিলে মানাবে।</p></div>
        @if($isDownload)
        <div>
            <label for="file" class="block text-sm mb-1">ফাইল</label>
            @if($item->file)<p class="mb-2 text-sm">এখন আছে: <b class="break-all">{{ $item->file_name }}</b> ({{ $item->fileLabel() }})। বদলাতে চাইলে নতুন ফাইল দিন।</p>@endif
            <input id="file" name="file" type="file" @required(! $item->file) accept=".{{ implode(',.', \App\Models\FreeItem::EXTENSIONS) }}" class="w-full text-sm">
            <p class="mt-1 text-xs text-slate-500">PDF, ZIP, Word, Excel, PowerPoint, ছবি, অডিও বা ভিডিও। সর্বোচ্চ {{ $maxMb }} MB।</p>
            <p id="too-big" class="mt-1 text-sm text-rose-700 font-semibold" role="alert" hidden>ফাইলটা {{ $maxMb }} MB-এর বেশি। ছোট ফাইল দিন।</p>
        </div>
        <script>
            // A file over the server's limit would end on an error page, so stop it here.
            document.getElementById('file').addEventListener('change', function () {
                const tooBig = (this.files[0]?.size ?? 0) > {{ $maxMb }} * 1024 * 1024;
                document.getElementById('too-big').hidden = !tooBig;
                if (tooBig) { this.value = ''; }
            });
        </script>
        @endif
        <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($errors->any() ? old('active') : $item->active)> ওয়েবসাইটে দেখান</label>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    @if($item->exists)
        <form method="POST" action="{{ route('admin.free.delete', $item) }}" class="mt-4" onsubmit="return confirm('এটা মুছে ফেলবেন?')">@csrf<button class="text-rose-600 text-sm">মুছে ফেলুন</button></form>
    @endif
</div>
@endsection
