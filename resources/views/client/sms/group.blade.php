@extends('layouts.app')
@section('title', $group->name)
@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-6"><div><a href="{{ route('client.sms.groups') }}" class="text-sm text-indigo-600">&larr; সব গ্রুপ</a><h1 class="text-2xl font-bold">{{ $group->name }} <span class="text-base font-normal text-slate-500">{{ number_format($group->contacts_count) }} নম্বর</span></h1></div>
    <form method="POST" action="{{ route('client.sms.groups.delete', $group) }}" onsubmit="return confirm('গ্রুপ আর এর সব নম্বর মুছে যাবে। নিশ্চিত?')">@csrf<button class="text-rose-600 text-sm">গ্রুপ মুছুন</button></form></div>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl shadow h-fit">
        <form class="p-4 border-b"><input name="q" value="{{ request('q') }}" aria-label="খুঁজুন" placeholder="নাম বা নম্বর দিয়ে খুঁজুন" class="w-full border rounded-lg px-3 py-2"></form>
        <table class="w-full text-sm"><tbody>
        @forelse($contacts as $c)
            <tr class="border-t first:border-0"><td class="p-3 font-mono">{{ $c->phone }}</td><td class="p-3">{{ $c->name }}</td><td class="p-3 text-right"><form method="POST" action="{{ route('client.sms.groups.contacts.delete', [$group, $c]) }}">@csrf<button class="text-rose-600">মুছুন</button></form></td></tr>
        @empty <tr><td class="p-6 text-center text-slate-500">কোনো নম্বর নেই।</td></tr> @endforelse
        </tbody></table>
        @if($contacts->hasPages())<div class="p-4 border-t">{{ $contacts->links() }}</div>@endif
    </div>
    <form method="POST" action="{{ route('client.sms.groups.import', $group) }}" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-5 space-y-3 h-fit">@csrf
        <h2 class="font-semibold">নম্বর যোগ করুন</h2>
        <label for="numbers" class="block text-sm">প্রতি লাইনে: নম্বর, নাম</label><textarea id="numbers" name="numbers" rows="7" placeholder="01712345678, রহিম&#10;01812345678, করিম" class="w-full border rounded-lg px-3 py-2 font-mono text-sm">{{ old('numbers') }}</textarea>
        <label for="file" class="block text-sm">অথবা CSV / TXT ফাইল</label><input id="file" type="file" name="file" accept=".csv,.txt" class="text-sm w-full">
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">যোগ করুন</button>
    </form>
</div>
@endsection
