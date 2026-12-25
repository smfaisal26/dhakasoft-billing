@extends('layouts.app')
@section('title', 'SMS প্যাকেজ')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">SMS প্যাকেজ</h1><a href="{{ route('admin.sms.packages.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন প্যাকেজ</a></div>
<div class="bg-white rounded-xl shadow overflow-x-auto"><table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নাম</th><th class="p-3">কার জন্য</th><th class="p-3">SMS</th><th class="p-3">দাম</th><th class="p-3">প্রতি SMS</th><th class="p-3">স্ট্যাটাস</th></tr></thead><tbody>
    @forelse($packages as $p)<tr class="border-t hover:bg-slate-50"><td class="p-3"><a class="text-indigo-600" href="{{ route('admin.sms.packages.edit', $p) }}">{{ $p->name }}</a></td><td class="p-3">{{ $p->audience === 'reseller' ? 'রিসেলার' : 'ক্লায়েন্ট' }}</td><td class="p-3">{{ number_format($p->credits) }}</td><td class="p-3">{{ \App\Services\Billing::money($p->price) }}</td><td class="p-3">{{ number_format($p->rate(), 3) }}</td><td class="p-3">@include('partials.status', ['s' => $p->active ? 'active' : 'inactive'])</td></tr>
    @empty <tr><td colspan="6" class="p-6 text-center text-slate-500">কোনো প্যাকেজ নেই। ক্লায়েন্ট আর রিসেলারদের জন্য আলাদা দামে প্যাকেজ বানান।</td></tr> @endforelse</tbody></table></div>
@endsection
