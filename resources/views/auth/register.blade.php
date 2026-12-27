@extends('layouts.app')
@section('title', 'Register')
@section('content')
<div class="max-w-lg mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">Create an account</h1>
    <form method="POST" action="{{ route('register') }}" class="grid grid-cols-2 gap-4">@csrf
        <div class="col-span-2"><label class="block text-sm mb-1">Full name *</label><input name="name" value="{{ old('name') }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">Email *</label><input name="email" type="email" value="{{ old('email') }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">Mobile *</label><input name="phone" value="{{ old('phone') }}" required class="w-full border rounded-lg px-3 py-2" placeholder="01XXXXXXXXX"></div>
        <div class="col-span-2"><label class="block text-sm mb-1">Company</label><input name="company" value="{{ old('company') }}" class="w-full border rounded-lg px-3 py-2"></div>
        <div class="col-span-2"><label class="block text-sm mb-1">Address</label><input name="address" value="{{ old('address') }}" class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">Password *</label><input name="password" type="password" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">Confirm password *</label><input name="password_confirmation" type="password" required class="w-full border rounded-lg px-3 py-2"></div>
        <button class="col-span-2 bg-indigo-600 text-white rounded-lg py-2.5 font-semibold">Register</button>
    </form>
</div>
@endsection
