@extends('layouts.app')
@section('title', 'আমার সার্ভিস')
@section('content')
<h1 class="text-2xl font-bold mb-6">আমার সার্ভিস</h1>
<div class="bg-white rounded-xl shadow">@include('client._services_table')</div>
<div class="mt-4">{{ $services->links() }}</div>
@endsection
