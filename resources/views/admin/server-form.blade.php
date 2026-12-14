@extends('layouts.app')
@section('title', 'সার্ভার')
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-xl shadow p-8">
    <h1 class="text-2xl font-bold mb-6">{{ $server->exists ? 'সার্ভার এডিট' : 'নতুন WHM সার্ভার' }}</h1>
    <form method="POST" action="{{ $server->exists ? route('admin.servers.update', $server) : route('admin.servers.store') }}" class="space-y-4">@csrf
        <div><label class="block text-sm mb-1">নাম</label><input name="name" value="{{ old('name', $server->name) }}" required placeholder="BD Server 1" class="w-full border rounded-lg px-3 py-2"></div>
        <div class="grid grid-cols-3 gap-3">
            <div class="col-span-2"><label class="block text-sm mb-1">হোস্টনেম</label><input name="hostname" value="{{ old('hostname', $server->hostname) }}" required placeholder="server1.yourdomain.com" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">পোর্ট</label><input name="port" type="number" value="{{ old('port', $server->port) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div><label class="block text-sm mb-1">WHM ইউজারনেম (root বা reseller)</label><input name="username" value="{{ old('username', $server->username) }}" required class="w-full border rounded-lg px-3 py-2"></div>
        <div><label class="block text-sm mb-1">API Token {{ $server->exists ? '(বদলাতে চাইলে দিন)' : '' }}</label><input name="api_token" type="password" autocomplete="off" class="w-full border rounded-lg px-3 py-2" {{ $server->exists ? '' : 'required' }}>
            <p class="text-xs text-slate-500 mt-1">WHM &rarr; Development &rarr; Manage API Tokens থেকে তৈরি করুন। টোকেন এনক্রিপ্ট করে রাখা হয়।</p></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm mb-1">Nameserver 1</label><input name="nameserver1" value="{{ old('nameserver1', $server->nameserver1) }}" class="w-full border rounded-lg px-3 py-2"></div>
            <div><label class="block text-sm mb-1">Nameserver 2</label><input name="nameserver2" value="{{ old('nameserver2', $server->nameserver2) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <div><label class="block text-sm mb-1">সর্বোচ্চ অ্যাকাউন্ট (0 = সীমা নেই)</label><input name="max_accounts" type="number" value="{{ old('max_accounts', $server->max_accounts ?? 0) }}" class="w-full border rounded-lg px-3 py-2"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="verify_ssl" value="1" @checked(old('verify_ssl', $server->verify_ssl))> SSL সার্টিফিকেট যাচাই করবে (self-signed হলে বন্ধ রাখুন)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $server->active))> Active</label>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
</div>
@endsection
