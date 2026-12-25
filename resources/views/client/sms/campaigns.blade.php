@extends('layouts.app')
@section('title', 'SMS রিপোর্ট')
@section('content')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">SMS রিপোর্ট</h1><a href="{{ route('client.sms.compose') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন SMS</a></div>
<div class="bg-white rounded-xl shadow">@include('client.sms._campaigns')</div>
<div class="mt-4">{{ $campaigns->links() }}</div>
@endsection
