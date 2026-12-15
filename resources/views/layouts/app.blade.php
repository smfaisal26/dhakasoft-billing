@php($company = \App\Models\Setting::get('company_name'))
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Billing') - {{ $company }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', system-ui, sans-serif; }
        @media print { .no-print { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
@php($admin = auth()->check() && request()->routeIs('admin.*'))
<header class="no-print {{ $admin ? 'bg-slate-900' : 'bg-indigo-700' }} text-white">
    <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center gap-4">
        <a href="{{ route('home') }}" class="font-bold text-lg">{{ $company }} @if($admin)<span class="text-xs bg-amber-400 text-slate-900 rounded px-2 ml-1">ADMIN</span>@endif</a>
        <nav class="flex flex-wrap gap-1 text-sm flex-1">
            @auth
                @if($admin)
                    @foreach(['admin.dashboard' => 'ড্যাশবোর্ড', 'admin.clients' => 'ক্লায়েন্ট', 'admin.products' => 'প্রোডাক্ট', 'admin.services' => 'সার্ভিস', 'admin.domains' => 'ডোমেইন', 'admin.tlds' => 'TLD দাম', 'admin.coupons' => 'কুপন', 'admin.invoices' => 'ইনভয়েস', 'admin.payments' => 'পেমেন্ট', 'admin.tickets' => 'টিকেট', 'admin.servers' => 'সার্ভার', 'admin.settings' => 'সেটিংস'] as $r => $l)
                        <a href="{{ route($r) }}" class="px-3 py-1.5 rounded hover:bg-white/10 {{ request()->routeIs($r.'*') ? 'bg-white/15' : '' }}">{{ $l }}</a>
                    @endforeach
                @else
                    @foreach(['client.dashboard' => 'ড্যাশবোর্ড', 'client.services' => 'আমার সার্ভিস', 'client.domains' => 'আমার ডোমেইন', 'client.invoices' => 'ইনভয়েস', 'client.tickets' => 'সাপোর্ট', 'home' => 'নতুন অর্ডার', 'domains.search' => 'ডোমেইন খুঁজুন'] as $r => $l)
                        <a href="{{ route($r) }}" class="px-3 py-1.5 rounded hover:bg-white/10 {{ request()->routeIs($r) || request()->routeIs($r.'.*') ? 'bg-white/15' : '' }}">{{ $l }}</a>
                    @endforeach
                @endif
            @endauth
        </nav>
        <div class="flex items-center gap-3 text-sm">
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ $admin ? route('client.dashboard') : route('admin.dashboard') }}" class="underline opacity-80">{{ $admin ? 'ক্লায়েন্ট ভিউ' : 'অ্যাডমিন' }}</a>
                @else
                    <a href="{{ route('client.profile') }}" class="opacity-90">{{ auth()->user()->name }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="bg-white/15 rounded px-3 py-1.5">লগআউট</button></form>
            @else
                <a href="{{ route('login') }}">লগইন</a>
                <a href="{{ route('register') }}" class="bg-white text-indigo-700 rounded px-3 py-1.5 font-semibold">রেজিস্টার</a>
            @endauth
        </div>
    </div>
</header>
<main class="max-w-7xl mx-auto px-4 py-6">
    @if(session('ok'))<div class="no-print mb-4 rounded-lg bg-emerald-100 text-emerald-800 px-4 py-3">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="no-print mb-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3">{{ session('err') }}</div>@endif
    @if($errors->any())
        <div class="no-print mb-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
@php($helpline = \App\Models\Setting::get('company_phone'))
@php($supportEmail = \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email'))
@php($officeAddress = \App\Models\Setting::get('company_address'))
<footer class="no-print border-t bg-white mt-10">
    <div class="max-w-7xl mx-auto px-4 py-6 grid gap-4 sm:grid-cols-3 text-sm text-slate-600">
        <div><div class="font-semibold text-slate-800">{{ $company }}</div><div class="text-xs mt-1">&copy; {{ date('Y') }} সর্বস্বত্ব সংরক্ষিত</div></div>
        <div class="space-y-1">
            @if($helpline)<div>হেল্পলাইন: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $helpline) }}" class="text-indigo-600">{{ $helpline }}</a></div>@endif
            @if($supportEmail)<div>ইমেইল: <a href="mailto:{{ $supportEmail }}" class="text-indigo-600">{{ $supportEmail }}</a></div>@endif
        </div>
        @if($officeAddress)<div><div class="font-semibold text-slate-800">অফিসের ঠিকানা</div><div class="whitespace-pre-line">{{ $officeAddress }}</div></div>@endif
    </div>
</footer>
</body>
</html>
