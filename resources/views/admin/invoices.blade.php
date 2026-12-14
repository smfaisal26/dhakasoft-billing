@extends('layouts.app')
@section('title', 'ইনভয়েস')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold">ইনভয়েস</h1>
    <div class="flex gap-2 text-sm">@foreach(['' => 'সব', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'cancelled' => 'Cancelled'] as $k => $l)<a href="?status={{ $k }}" class="px-3 py-1 rounded {{ (string) request('status') === $k ? 'bg-slate-800 text-white' : 'bg-white' }}">{{ $l }}</a>@endforeach</div>
    <a href="{{ route('admin.invoices.create') }}" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">+ নতুন ইনভয়েস</a>
</div>
<div class="bg-white rounded-xl shadow">@include('admin._invoices_table')</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
