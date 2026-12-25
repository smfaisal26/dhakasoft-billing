@extends('layouts.app')
@section('title', 'SMS ক্যাম্পেইন')
@section('content')
<div class="flex flex-wrap gap-3 justify-between items-center mb-6"><h1 class="text-2xl font-bold">সব ক্যাম্পেইন</h1><div class="flex gap-2 text-sm"><a href="{{ route('admin.sms.campaigns') }}" class="rounded-full px-3 py-1 {{ request('status') ? 'bg-white' : 'bg-indigo-600 text-white' }}">সব</a>@foreach(\App\Models\SmsCampaign::STATUSES as $s => $l)<a href="{{ route('admin.sms.campaigns', ['status' => $s]) }}" class="rounded-full px-3 py-1 {{ request('status') === $s ? 'bg-indigo-600 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div></div>
<div class="bg-white rounded-xl shadow">@include('client.sms._campaigns', ['admin' => true])</div>
<div class="mt-4">{{ $campaigns->links() }}</div>
@endsection
