@php($company = \App\Models\Setting::get('company_name'))
@php($front = $front ?? false)
{{-- A page with one goal, such as an offer: only the logo above it, and no menu or footer. --}}
@php($logoOnly = $logoOnly ?? false)
{{-- The public website is in English, the client and admin panels are in Bangla. --}}
@php($en = $front || auth()->guest())
{{-- The website links to the blog once it has a post. --}}
@php($smsOnly = config('app.sms_only'))
@php($hasBlog = $en && ! $smsOnly && \App\Models\Post::published()->exists())
@php($helpline = \App\Models\Setting::get('company_phone'))
@php($phoneIcon = '<svg class="w-5 h-5 text-[#c2410c]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.600 10.800c1.400 2.800 3.800 5.100 6.600 6.600l2.200-2.200c.3-.3.7-.4 1-.2 1.100.4 2.300.6 3.600.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.600 21 3 13.400 3 4c0-.6.4-1 1-1h3.500c.6 0 1 .4 1 1 0 1.200.2 2.400.6 3.600.1.300 0 .7-.2 1l-2.300 2.200Z"/></svg>')
<!DOCTYPE html>
<html lang="{{ $en ? 'en' : 'bn' }}"@if($front) class="website"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Billing') - {{ $company }}</title>
    @include('partials.seo')
    @include('partials.meta-pixel')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @if($en)
    @foreach([400, 700] as $weight)<link rel="preload" href="{{ asset("assets/fonts/hind-siliguri-latin-{$weight}.woff2") }}" as="font" type="font/woff2" crossorigin>@endforeach

    {{-- Visitors get the styles inside the page: the server is far away, and a separate file costs one more round trip before anything shows. --}}
    <style>{!! str_replace('url(fonts/', 'url('.asset('assets/fonts').'/', file_get_contents(public_path('assets/app.css'))) !!}</style>
    @else
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
    @endif
    @if(($seo ?? null) && ! $smsOnly)
    {{-- Fetches a page of the website when the visitor points at its link, so that it opens at once. --}}
    <script type="speculationrules">{"prefetch":[{"where":{"href_matches":["/","/hosting","/bulk-sms","/domains","/services/*","/free"{!! $hasBlog ? ',"/blog","/blog/*"' : '' !!}]},"eagerness":"moderate"}]}</script>
    @endif
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
@php($admin = auth()->check() && request()->routeIs('admin.*'))
@php($menu = $front || ! auth()->check() ? [] : ($admin
    ? ['admin.dashboard' => ['ড্যাশবোর্ড', '🏠'], 'admin.clients' => ['ক্লায়েন্ট', '👥'], 'admin.menus' => ['কাস্টমার মেনু', '☰'], 'admin.products' => ['প্রোডাক্ট', '📦'], 'admin.services' => ['সার্ভিস', '🖥️'], 'admin.domains' => ['ডোমেইন', '🌐'], 'admin.tlds' => ['TLD দাম', '🏷️'], 'admin.coupons' => ['কুপন', '🎟️'], 'admin.offer' => ['নিউ ইয়ার অফার', '🎉'], 'admin.pixel' => ['ফেসবুক পিক্সেল', '📈'], 'admin.invoices' => ['ইনভয়েস', '🧾'], 'admin.payments' => ['পেমেন্ট', '💳'], 'admin.tickets' => ['টিকেট', '💬'], 'admin.posts' => ['ব্লগ', '✍️'], 'admin.free' => ['ফ্রি', '🎁'], 'admin.servers' => ['সার্ভার', '🗄️'], 'admin.settings' => ['সেটিংস', '⚙️']]
    : ['client.dashboard' => ['ড্যাশবোর্ড', '🏠']] + collect(\App\Services\ClientMenu::items())->except('sms')->filter(fn ($item, $key) => auth()->user()->hasMenu($key))->mapWithKeys(fn ($item) => [$item['route'] => [$item['label'], $item['icon']]])->all()))
@if($smsOnly && $admin)
@php($menu = array_diff_key($menu, array_flip(['admin.services', 'admin.domains', 'admin.tlds', 'admin.coupons', 'admin.offer', 'admin.pixel', 'admin.posts', 'admin.free', 'admin.servers'])))
@php($menu['admin.products'][0] = 'SMS প্যাকেজ')
@endif
@php($clientLogin = auth()->check() && session()->has(\App\Http\Controllers\Admin\ClientLoginController::SESSION_KEY))
@php($homeUrl = route($menu && ! auth()->user()->hasMenu('order') ? 'client.dashboard' : 'home'))
@php($smsMenu = ! $menu ? [] : ($admin
    ? ['admin.sms.index' => 'ওভারভিউ', 'admin.sms.campaigns' => 'সব ক্যাম্পেইন', 'admin.sms.customers' => 'কাস্টমার ও রিসেলার', 'admin.sms.senders' => 'Sender ID', 'admin.sms.gateways' => 'গেটওয়ে / API', 'admin.sms.blocks' => 'ব্লকলিস্ট', 'admin.sms.settings' => 'রেট ও সেটিংস', 'client.sms.compose' => 'নিজে SMS পাঠান ↗']
    : (! auth()->user()->hasSmsMenu() ? [] : array_filter(['client.sms.index' => 'ওভারভিউ', 'client.sms.compose' => 'SMS পাঠান', 'client.sms.campaigns' => 'রিপোর্ট', 'client.sms.groups' => 'কন্টাক্ট গ্রুপ', 'client.sms.templates' => 'টেমপ্লেট', 'client.sms.senders' => 'Sender ID', 'client.sms.topup' => 'টাকা যোগ করুন', 'client.sms.reseller' => auth()->user()->isSmsReseller() ? 'আমার ক্লায়েন্ট (রিসেলার)' : null, 'client.sms.api' => 'ডেভেলপার API']))))
{{-- The SMS site has no BULK SMS menu: its pages are in the sidebar itself, and its overview is the dashboard. Balances and rates are under the clients. --}}
@if($smsOnly && $menu)
@php($smsIcons = ['compose' => '✉️', 'campaigns' => '📊', 'senders' => '🏷️', 'gateways' => '🔌', 'blocks' => '🚫', 'settings' => '🎚️', 'groups' => '📒', 'templates' => '📝', 'topup' => '💳', 'reseller' => '👥', 'api' => '🧩'])
@php($smsPages = collect($smsMenu)->except(['admin.sms.index', 'client.sms.index', 'admin.sms.customers'])->map(fn ($label, $r) => [$label, $smsIcons[\Illuminate\Support\Str::afterLast($r, '.')]])->all())
@php($menu = array_slice($menu, 0, $admin ? 2 : 1, true) + $smsPages + $menu)
@php($smsMenu = [])
@endif
@php($smsOpen = request()->routeIs('*.sms.*'))
@php($isActive = fn (string $r): bool => request()->routeIs($r) || request()->routeIs($r.'.*'))
<div class="{{ $menu ? 'lg:pl-64 print:!pl-0' : '' }}">
@if($clientLogin)
<div class="no-print bg-amber-400 text-slate-900 px-4 py-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm lg:sticky lg:top-0 lg:z-20">
    <span>আপনি <b>{{ auth()->user()->name }}</b>-এর ক্লায়েন্ট প্যানেলে আছেন</span>
    <form method="POST" action="{{ route('client-login.stop') }}">@csrf<button class="bg-slate-900 text-white rounded-lg px-3 py-1.5 font-semibold">↩ অ্যাডমিনে ফিরুন</button></form>
</div>
@endif
<header class="no-print {{ $menu ? 'lg:hidden' : '' }} {{ $admin ? 'border-slate-900' : 'border-indigo-700' }} bg-white border-b-4 sticky top-0 z-30 shadow">
    @if($front && $helpline && ! $logoOnly)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $helpline) }}" class="sm:hidden flex items-center justify-center gap-2 py-2 bg-[#e6f5fb] font-bold">{!! $phoneIcon !!}{{ $helpline }}</a>@endif
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center gap-4">
        @if($menu)
            <button type="button" class="-ml-1 p-2 rounded hover:bg-slate-100" aria-label="মেনু খুলুন" onclick="toggleDrawer(true)">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        @endif
        <a href="{{ $homeUrl }}" class="flex items-center gap-2"><img src="{{ asset('images/logo.png') }}" alt="{{ $company }}" width="704" height="144" class="h-8 w-auto">@if($admin)<span class="text-xs font-bold bg-amber-400 text-slate-900 rounded px-2">ADMIN</span>@endif</a>
        @if($front && $smsOnly)
        <nav class="hidden lg:flex items-center gap-6 ml-8 font-medium">
            <a href="#packages" class="hover:text-indigo-700">Packages</a>
            <a href="#features" class="hover:text-indigo-700">Features</a>
            <a href="#api" class="hover:text-indigo-700">SMS API</a>
        </nav>
        @elseif($front && ! $logoOnly)
        <nav class="hidden lg:flex items-center gap-6 ml-8 font-medium">
            <a href="{{ route('home') }}#services" class="hover:text-indigo-700">Services</a>
            <a href="{{ route('domains.search') }}" class="hover:text-indigo-700">Domain</a>
            <a href="{{ route('packages', 'hosting') }}" class="hover:text-indigo-700">Hosting</a>
            <a href="{{ route('packages', 'bulk-sms') }}" class="hover:text-indigo-700">Bulk SMS</a>
            <a href="{{ route('free') }}" class="hover:text-indigo-700">Free</a>
            @if($hasBlog)<a href="{{ route('blog') }}" class="hover:text-indigo-700">Blog</a>@endif
        </nav>
        @endif
        @unless($logoOnly)
        <div class="flex items-center gap-3 text-sm ml-auto">
            @if($front && $helpline)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $helpline) }}" class="hidden sm:flex items-center gap-2 mr-2 text-lg font-bold">{!! $phoneIcon !!}{{ $helpline }}</a>@endif
            @if($front && auth()->check())
                <a href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'client.dashboard') }}" class="bg-indigo-700 text-white rounded px-3 py-1.5 font-semibold">{{ auth()->user()->isAdmin() ? 'Admin Panel' : 'My Account' }}</a>
            @endif
            @if($front && ! $smsOnly)<a href="{{ route('free') }}" class="lg:hidden font-semibold text-indigo-700">Free</a>@endif
            @guest
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}" class="bg-indigo-700 text-white rounded px-3 py-1.5 font-semibold">Register</a>
            @endguest
        </div>
        @endunless
    </div>
</header>
@if($menu)
<div id="drawer-overlay" class="no-print lg:hidden fixed inset-0 z-40 bg-black/50 opacity-0 pointer-events-none transition-opacity" onclick="toggleDrawer(false)"></div>
<aside id="drawer" class="no-print fixed inset-y-0 left-0 z-50 w-72 lg:w-64 max-w-[85vw] bg-white shadow-xl lg:shadow -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col" aria-label="মেনু">
    <div class="px-5 py-4 flex items-center justify-between gap-3">
        <a href="{{ $homeUrl }}"><img src="{{ asset('images/logo.png') }}" alt="{{ $company }}" width="704" height="144" class="w-44 h-auto"></a>
        <button type="button" class="lg:hidden p-1 rounded hover:bg-slate-100" aria-label="মেনু বন্ধ করুন" onclick="toggleDrawer(false)">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <div class="{{ $admin ? 'bg-slate-900' : 'bg-indigo-700' }} text-white px-5 py-3">
        <div class="flex items-center gap-2 text-sm font-semibold"><span class="truncate">{{ auth()->user()->name }}</span>@if($admin)<span class="text-xs font-bold bg-amber-400 text-slate-900 rounded px-2">ADMIN</span>@endif</div>
        <div class="text-xs opacity-70 truncate">{{ auth()->user()->email }}</div>
    </div>
    <nav class="flex-1 overflow-y-auto py-2">
        @foreach($menu as $r => [$l, $icon])
            <a href="{{ route($r) }}" class="flex items-center gap-3 px-5 py-3 lg:py-2.5 text-[15px] {{ $isActive($r) ? 'bg-indigo-50 text-indigo-700 font-semibold border-l-4 border-indigo-600' : 'text-slate-700 hover:bg-slate-50 border-l-4 border-transparent' }}">
                <span class="w-6 text-center">{{ $icon }}</span>{{ $l }}
            </a>
        @endforeach
        @if($smsMenu && config('app.sms_url'))
            <a href="{{ rtrim(config('app.sms_url'), '/').($admin ? '/admin/sms' : '/client/sms') }}" class="flex items-center gap-3 px-5 py-3 lg:py-2.5 text-[15px] text-slate-700 hover:bg-slate-50 border-l-4 border-transparent"><span class="w-6 text-center">📨</span>BULK SMS ↗</a>
        @elseif($smsMenu)
            <details class="group" @if($smsOpen) open @endif>
                <summary class="flex items-center gap-3 px-5 py-3 lg:py-2.5 text-[15px] cursor-pointer list-none [&::-webkit-details-marker]:hidden border-l-4 {{ $smsOpen ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-slate-700 hover:bg-slate-50' }}">
                    <span class="w-6 text-center">📨</span>BULK SMS<span class="ml-auto text-xs transition-transform group-open:rotate-90" aria-hidden="true">▶</span>
                </summary>
                @foreach($smsMenu as $r => $l)
                    <a href="{{ route($r) }}" class="block pl-[60px] pr-5 py-2.5 lg:py-1.5 text-sm {{ $isActive($r) ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">{{ $l }}</a>
                @endforeach
            </details>
        @endif
    </nav>
    <div class="border-t p-4 space-y-2 text-sm">
        @if(auth()->user()->isAdmin())
            <a href="{{ $admin ? route('client.dashboard') : route('admin.dashboard') }}" class="block text-indigo-600">{{ $admin ? '↔ ক্লায়েন্ট ভিউ' : '↔ অ্যাডমিন প্যানেল' }}</a>
        @else
            <a href="{{ route('client.profile') }}" class="block text-indigo-600">👤 আমার প্রোফাইল</a>
        @endif
        @if($clientLogin)<form method="POST" action="{{ route('client-login.stop') }}">@csrf<button class="text-indigo-600">↩ অ্যাডমিনে ফিরুন</button></form>@endif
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
    // Long menus: start with the open page's link in view.
    (() => {
        const nav = document.querySelector('#drawer nav');
        const current = nav.querySelector('a.font-semibold');
        if (current && current.offsetTop + current.offsetHeight > nav.offsetTop + nav.clientHeight) {
            nav.scrollTop = current.offsetTop - nav.offsetTop - nav.clientHeight / 2;
        }
    })();
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { toggleDrawer(false); } });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', () => toggleDrawer(false));
</script>
@endif
<main class="{{ $front ? '' : 'max-w-7xl mx-auto px-4 py-6' }}">
    @if(session('ok'))<div class="no-print mb-4 rounded-lg bg-emerald-100 text-emerald-800 px-4 py-3">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="no-print mb-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3">{{ session('err') }}</div>@endif
    @if($errors->any())
        <div class="no-print mb-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
@php($supportEmail = \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email'))
@php($officeAddress = \App\Models\Setting::get('company_address'))
@if($logoOnly)
@elseif($en)
@include('partials.website-footer')
@else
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
@endif
</div>
</body>
</html>
