@extends('layouts.app')
@section('title', 'কাস্টমার মেনু')
@section('content')
<h1 class="text-2xl font-bold mb-1">কাস্টমার মেনু</h1>
<p class="text-sm text-slate-500 mb-6">টিক দেওয়া মেনুগুলোই কাস্টমার তার প্যানেলে পাবে। ড্যাশবোর্ড আর প্রোফাইল সবসময় থাকে।</p>
<form method="POST" action="{{ route('admin.menus.defaults') }}" class="bg-white rounded-xl shadow p-5 mb-6">@csrf
    <h2 class="font-semibold">সবার জন্য মেনু</h2>
    <p class="text-xs text-slate-500 mb-4">যেসব কাস্টমারের আলাদা মেনু ঠিক করা নেই, আর নতুন কাস্টমার, সবাই এগুলো পাবে।</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2 mb-4">@include('admin._menu_checkboxes', ['shown' => fn (string $key): bool => \App\Services\ClientMenu::shownByDefault($key)])</div>
    <button class="bg-indigo-600 text-white rounded-lg px-6 py-2 font-semibold">সেভ</button>
</form>
<div class="bg-white rounded-xl shadow overflow-x-auto">
    <h2 class="p-5 font-semibold">কাস্টমার অনুযায়ী</h2>
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left"><tr><th class="p-3">কাস্টমার</th><th class="p-3">যে মেনু পাচ্ছে</th><th class="p-3">ধরন</th><th class="p-3"></th></tr></thead>
        <tbody>
        @forelse($clients as $c)
            <tr class="border-t">
                <td class="p-3">{{ $c->name }}<div class="text-xs text-slate-500">{{ $c->email }}</div></td>
                <td class="p-3"><div class="flex flex-wrap gap-1">@foreach(\App\Services\ClientMenu::items() as $key => $item)@if($c->hasMenu($key))<span class="bg-slate-100 rounded px-2 py-0.5 text-xs whitespace-nowrap">{{ $item['label'] }}</span>@endif @endforeach</div></td>
                <td class="p-3 whitespace-nowrap">@if($c->hasOwnMenus())<span class="bg-amber-100 text-amber-800 rounded px-2 py-0.5 text-xs">আলাদা</span>@else<span class="text-xs text-slate-500">সবার মতো</span>@endif</td>
                <td class="p-3 text-right whitespace-nowrap"><a href="{{ route('admin.clients.show', $c) }}#menus" class="text-indigo-600">মেনু বদলান</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-6 text-center text-slate-500">কোনো ক্লায়েন্ট নেই।</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $clients->links() }}</div>
@endsection
