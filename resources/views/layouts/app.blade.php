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
@php($menu = ! auth()->check() ? [] : ($admin
    ? ['admin.dashboard' => ['ড্যাশবোর্ড', '🏠'], 'admin.clients' => ['ক্লায়েন্ট', '👥'], 'admin.products' => ['প্রোডাক্ট', '📦'], 'admin.services' => ['সার্ভিস', '🖥️'], 'admin.domains' => ['ডোমেইন', '🌐'], 'admin.tlds' => ['TLD দাম', '🏷️'], 'admin.coupons' => ['কুপন', '🎟️'], 'admin.invoices' => ['ইনভয়েস', '🧾'], 'admin.payments' => ['পেমেন্ট', '💳'], 'admin.tickets' => ['টিকেট', '💬'], 'admin.servers' => ['সার্ভার', '🗄️'], 'admin.settings' => ['সেটিংস', '⚙️']]
    : ['client.dashboard' => ['ড্যাশবোর্ড', '🏠'], 'client.services' => ['আমার সার্ভিস', '🖥️'], 'client.domains' => ['আমার ডোমেইন', '🌐'], 'client.invoices' => ['ইনভয়েস', '🧾'], 'client.tickets' => ['সাপোর্ট', '💬'], 'home' => ['নতুন অর্ডার', '🛒'], 'domains.search' => ['ডোমেইন খুঁজুন', '🔎']]))
@php($isActive = fn (string $r): bool => request()->routeIs($r) || request()->routeIs($r.'.*'))
<header class="no-print {{ $admin ? 'bg-slate-900' : 'bg-indigo-700' }} text-white sticky top-0 z-30 shadow">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center gap-4">
        @if($menu)
            <button type="button" class="lg:hidden -ml-1 p-2 rounded hover:bg-white/10" aria-label="মেনু খুলুন" onclick="toggleDrawer(true)">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        @endif
        <a href="{{ route('home') }}" class="font-bold text-lg whitespace-nowrap">{{ $company }} @if($admin)<span class="text-xs bg-amber-400 text-slate-900 rounded px-2 ml-1">ADMIN</span>@endif</a>
        <nav class="hidden lg:flex flex-wrap gap-1 text-sm flex-1">
            @foreach($menu as $r => [$l, $icon])
                <a href="{{ route($r) }}" class="px-3 py-1.5 rounded hover:bg-white/10 {{ $isActive($r) ? 'bg-white/15' : '' }}">{{ $l }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-3 text-sm ml-auto">
            @auth
                <div class="hidden lg:flex items-center gap-3">
                    @if(auth()->user()->isAdmin())
                        <a href="{{ $admin ? route('client.dashboard') : route('admin.dashboard') }}" class="underline opacity-80">{{ $admin ? 'ক্লায়েন্ট ভিউ' : 'অ্যাডমিন' }}</a>
                    @else
                        <a href="{{ route('client.profile') }}" class="opacity-90">{{ auth()->user()->name }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="bg-white/15 rounded px-3 py-1.5">লগআউট</button></form>
                </div>
            @else
                <a href="{{ route('login') }}">লগইন</a>
                <a href="{{ route('register') }}" class="bg-white text-indigo-700 rounded px-3 py-1.5 font-semibold">রেজিস্টার</a>
            @endauth
        </div>
    </div>
</header>
@if($menu)
<div id="drawer-overlay" class="no-print lg:hidden fixed inset-0 z-40 bg-black/50 opacity-0 pointer-events-none transition-opacity" onclick="toggleDrawer(false)"></div>
<aside id="drawer" class="no-print lg:hidden fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-white shadow-xl -translate-x-full transition-transform duration-200 flex flex-col" aria-label="মেনু">
    <div class="{{ $admin ? 'bg-slate-900' : 'bg-indigo-700' }} text-white px-5 py-4 flex items-start justify-between">
        <div>
            <div class="font-bold text-lg">{{ $company }}</div>
            <div class="text-sm opacity-90">{{ auth()->user()->name }}</div>
            <div class="text-xs opacity-70">{{ auth()->user()->email }}</div>
        </div>
        <button type="button" class="p-1 rounded hover:bg-white/10" aria-label="মেনু বন্ধ করুন" onclick="toggleDrawer(false)">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <nav class="flex-1 overflow-y-auto py-2">
        @foreach($menu as $r => [$l, $icon])
            <a href="{{ route($r) }}" class="flex items-center gap-3 px-5 py-3 text-[15px] {{ $isActive($r) ? 'bg-indigo-50 text-indigo-700 font-semibold border-l-4 border-indigo-600' : 'text-slate-700 hover:bg-slate-50 border-l-4 border-transparent' }}">
                <span class="w-6 text-center">{{ $icon }}</span>{{ $l }}
            </a>
        @endforeach
    </nav>
    <div class="border-t p-4 space-y-2 text-sm">
        @if(auth()->user()->isAdmin())
            <a href="{{ $admin ? route('client.dashboard') : route('admin.dashboard') }}" class="block text-indigo-600">{{ $admin ? '↔ ক্লায়েন্ট ভিউ' : '↔ অ্যাডমিন প্যানেল' }}</a>
        @else
            <a href="{{ route('client.profile') }}" class="block text-indigo-600">👤 আমার প্রোফাইল</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full bg-rose-50 text-rose-700 rounded-lg py-2 font-semibold">লগআউট</button></form>
    </div>
</aside>
<script>
    function toggleDrawer(open) {
        document.getElementById('drawer').classList.toggle('-translate-x-full', !open);
        const overlay = document.getElementById('drawer-overlay');
        overlay.classList.toggle('opacity-0', !open);
        overlay.classList.toggle('pointer-events-none', !open);
        document.body.classList.toggle('overflow-hidden', open);
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { toggleDrawer(false); } });
</script>
@endif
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
