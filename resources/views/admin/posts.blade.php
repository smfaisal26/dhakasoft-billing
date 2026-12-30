@extends('layouts.app')
@section('title', 'ব্লগ')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">ব্লগ</h1><a href="{{ route('admin.posts.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন পোস্ট</a></div>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">শিরোনাম</th><th class="p-3">অবস্থা</th><th class="p-3">প্রকাশের সময়</th><th class="p-3"></th></tr></thead>
    <tbody>
    @forelse($posts as $post)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3 min-w-[14rem]"><a class="text-indigo-600 font-semibold" href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a></td>
            <td class="p-3 whitespace-nowrap">
                @if($post->isPublished())<span class="rounded-full px-3 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800">প্রকাশিত</span>
                @elseif($post->published_at)<span class="rounded-full px-3 py-1 text-xs font-semibold bg-sky-100 text-sky-800">অপেক্ষায়</span>
                @else<span class="rounded-full px-3 py-1 text-xs font-semibold bg-amber-100 text-amber-800">খসড়া</span>@endif
            </td>
            <td class="p-3 whitespace-nowrap">{{ $post->published_at?->format('d M Y, h:i A') ?? '-' }}</td>
            <td class="p-3 whitespace-nowrap"><a class="text-indigo-600" target="_blank" href="{{ $post->isPublished() ? \App\Services\WebsiteSeo::postUrl($post) : route('blog.show', $post) }}">দেখুন ↗</a></td>
        </tr>
    @empty
        <tr><td colspan="4" class="p-6 text-center text-slate-500">এখনো কোনো পোস্ট নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $posts->links() }}</div>
@endsection
