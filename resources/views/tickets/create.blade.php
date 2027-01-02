@extends('layouts.app')
@section('title', 'নতুন টিকেট')
@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">নতুন সাপোর্ট টিকেট</h1>
    <form method="POST" action="{{ route('client.tickets.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">বিষয়</label><input name="subject" value="{{ old('subject') }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div class="grid grid-cols-3 gap-4">
            <div><label class="block text-sm mb-1">বিভাগ</label><select name="department" class="w-full border rounded-lg px-3 py-2"><option value="support">Technical Support</option><option value="billing">Billing</option><option value="sales">Sales</option></select></div>
            <div><label class="block text-sm mb-1">প্রায়োরিটি</label><select name="priority" class="w-full border rounded-lg px-3 py-2"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></div>
            @if($services->isNotEmpty() || ! config('app.sms_only'))<div><label class="block text-sm mb-1">সার্ভিস</label><select name="service_id" class="w-full border rounded-lg px-3 py-2"><option value="">-</option>@foreach($services as $s)<option value="{{ $s->id }}" @selected(request('service') == $s->id)>{{ $s->label() }}</option>@endforeach</select></div>@endif
        </div>
        <div><label class="block text-sm mb-1">বার্তা</label><textarea name="message" rows="8" required class="w-full border rounded-lg px-3 py-2">{{ old('message') }}</textarea></div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">টিকেট খুলুন</button>
    </form>
</div>
@endsection
