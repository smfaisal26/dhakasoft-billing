@extends('layouts.app')
@section('title', 'TLD দাম')
@section('content')
<h1 class="text-2xl font-bold mb-6">ডোমেইন এক্সটেনশন ও দাম</h1>
<div class="bg-white rounded-xl shadow p-4 overflow-x-auto text-sm">
    <div class="grid grid-cols-[7rem_7rem_7rem_7rem_5rem_6rem_4rem_auto] gap-2 font-semibold text-slate-600 pb-2 border-b min-w-[900px]">
        <div>TLD</div><div>রেজিস্টার/বছর</div><div>রিনিউ/বছর</div><div>ট্রান্সফার</div><div>ক্রম</div><div>API অটো</div><div>Active</div><div></div>
    </div>
    @foreach($tlds->push(null) as $t)
        <form method="POST" action="{{ $t ? route('admin.tlds.update', $t) : route('admin.tlds.store') }}" class="grid grid-cols-[7rem_7rem_7rem_7rem_5rem_6rem_4rem_auto] gap-2 items-center py-2 border-b min-w-[900px] {{ $t ? '' : 'bg-emerald-50' }}">@csrf
            <input name="tld" value="{{ $t?->tld }}" placeholder="com" required class="border rounded px-2 py-1 font-mono">
            <input name="register_price" type="number" step="0.01" value="{{ $t?->register_price }}" required class="border rounded px-2 py-1">
            <input name="renew_price" type="number" step="0.01" value="{{ $t?->renew_price }}" required class="border rounded px-2 py-1">
            <input name="transfer_price" type="number" step="0.01" value="{{ $t?->transfer_price }}" class="border rounded px-2 py-1">
            <input name="sort" type="number" value="{{ $t?->sort ?? 0 }}" class="border rounded px-2 py-1">
            <input type="checkbox" name="auto_register" value="1" @checked($t?->auto_register ?? true) class="justify-self-center">
            <input type="checkbox" name="active" value="1" @checked($t?->active ?? true) class="justify-self-center">
            <div class="flex gap-2">
                <button class="{{ $t ? 'bg-indigo-600' : 'bg-emerald-600' }} text-white rounded px-3 py-1 text-xs">{{ $t ? 'সেভ' : '+ যোগ করুন' }}</button>
                @if($t)<button formaction="{{ route('admin.tlds.delete', $t) }}" onclick="return confirm('মুছে ফেলবেন?')" class="text-rose-600 text-xs">মুছুন</button>@endif
            </div>
        </form>
    @endforeach
</div>
<p class="text-xs text-slate-500 mt-3">.com.bd-র মতো যেসব ডোমেইন রেজিস্ট্রার API দিয়ে হয় না, সেগুলোর "API অটো" বন্ধ রাখুন। তখন পেমেন্টের পর আপনি হাতে রেজিস্টার করবেন।</p>
@endsection
