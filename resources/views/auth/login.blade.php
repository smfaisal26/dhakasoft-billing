@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="max-w-md mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">Log in</h1>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">Password</label><input name="password" type="password" required class="w-full border rounded-lg px-3 py-2"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Remember me</label>
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold">Log in</button>
    </form>
    <p class="text-sm mt-4 text-center">No account yet? <a href="{{ route('register') }}" class="text-indigo-600 font-semibold">Register</a></p>
</div>
@endsection
