@extends('layouts.app')
@section('title', 'সার্ভার')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">cPanel/WHM সার্ভার</h1><a href="{{ route('admin.servers.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন সার্ভার</a></div>
<div class="bg-white rounded-xl shadow">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th><th class="p-3">হোস্টনেম</th><th class="p-3">অ্যাকাউন্ট</th><th class="p-3">নেমসার্ভার</th><th class="p-3">স্ট্যাটাস</th><th class="p-3"></th></tr></thead>
    <tbody>
    @forelse($servers as $s)
        <tr class="border-t">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.servers.edit', $s) }}">{{ $s->name }}</a></td>
            <td class="p-3">{{ $s->hostname }}:{{ $s->port }}</td>
            <td class="p-3">{{ $s->services_count }}{{ $s->max_accounts ? ' / '.$s->max_accounts : '' }}</td>
            <td class="p-3 text-xs">{{ $s->nameserver1 }}<br>{{ $s->nameserver2 }}</td>
            <td class="p-3">@include('partials.status', ['s' => $s->active ? 'active' : 'inactive'])</td>
            <td class="p-3"><form method="POST" action="{{ route('admin.servers.test', $s) }}">@csrf<button class="border rounded px-3 py-1 text-xs">কানেকশন টেস্ট</button></form></td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-6 text-center text-slate-500">কোনো সার্ভার নেই। WHM সার্ভার যোগ করলে হোস্টিং অ্যাকাউন্ট অটো তৈরি হবে।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
