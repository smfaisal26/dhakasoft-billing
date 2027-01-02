{{-- Footer of the public website. The panels keep the short one in the layout. --}}
@php($heading = 'text-lg font-bold text-white')
@php($link = 'inline-block py-1 hover:text-white hover:underline')
<footer class="no-print bg-slate-950 text-slate-300 {{ $front ? '' : 'mt-10' }}">
    <div class="h-1.5 bg-gradient-to-r from-[#16a6da] from-50% to-[#fb7a00] to-50%"></div>
    <div class="max-w-7xl mx-auto px-4 pt-12 pb-10 grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.5fr_.7fr_1.2fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-block bg-white rounded-xl px-4 py-3"><img src="{{ asset('images/logo.png') }}" alt="{{ $company }}" width="704" height="144" loading="lazy" class="h-9 w-auto"></a>
            <p class="mt-4 text-lg font-semibold text-white">Think Business, Think Dhaka Soft</p>
            <p class="mt-1">{{ $smsOnly ? 'Bulk SMS for offers, notices and reminders.' : 'Websites, software, hosting and marketing for your business.' }}</p>
        </div>
        @if($smsOnly)
        <nav aria-label="Bulk SMS">
            <h2 class="{{ $heading }}">Bulk SMS</h2>
            <ul class="mt-3">
                @foreach(['packages' => 'Packages', 'features' => 'Features', 'api' => 'SMS API'] as $part => $label)
                <li><a href="{{ route('home') }}#{{ $part }}" class="{{ $link }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        @else
        <nav aria-label="Services">
            <h2 class="{{ $heading }}">Our Services</h2>
            <ul class="mt-3 grid grid-cols-2 gap-x-5">
                @foreach(\App\Http\Controllers\HomeController::SERVICES as $slug => $service)
                <li><a href="{{ isset($service['route']) ? route(...$service['route']) : route('services.show', $slug) }}" class="{{ $link }}">{{ $service['title'] }}</a></li>
                @endforeach
            </ul>
        </nav>
        @endif
        <nav aria-label="Account">
            <h2 class="{{ $heading }}">Account</h2>
            <ul class="mt-3">
                <li><a href="{{ route('login') }}" class="{{ $link }}">Login</a></li>
                <li><a href="{{ route('register') }}" class="{{ $link }}">Register</a></li>
                <li><a href="{{ route('client.tickets') }}" class="{{ $link }}">Support</a></li>
                @unless($smsOnly)<li><a href="{{ route('free') }}" class="{{ $link }}">Free Tools</a></li>@endunless
                @if($hasBlog)<li><a href="{{ route('blog') }}" class="{{ $link }}">Blog</a></li>@endif
            </ul>
        </nav>
        <div>
            <h2 class="{{ $heading }}">Contact Us</h2>
            <ul class="mt-4 space-y-4">
                @foreach(array_filter([
                    $helpline ? ['tel:'.preg_replace('/[^0-9+]/', '', $helpline), $helpline, 'M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.500c.6 0 1 .4 1 1 0 1.200.2 2.400.6 3.600.1.3 0 .7-.2 1l-2.300 2.200Z', 'bg-[#fb7a00]'] : null,
                    $supportEmail ? ['mailto:'.$supportEmail, $supportEmail, 'M4 5h16a2 2 0 0 1 2 2v.4l-10 6-10-6V7a2 2 0 0 1 2-2Zm-2 4.700V17a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9.700l-10 6-10-6Z', 'bg-[#16a6da]'] : null,
                    $officeAddress ? [null, $officeAddress, 'M12 2a7 7 0 0 0-7 7c0 5.200 7 13 7 13s7-7.800 7-13a7 7 0 0 0-7-7Zm0 9.500a2.500 2.500 0 1 1 0-5 2.500 2.500 0 0 1 0 5Z', 'bg-white'] : null,
                ]) as [$url, $label, $icon, $colour])
                <li class="flex items-center gap-3">
                    <span class="shrink-0 w-10 h-10 rounded-full {{ $colour }} text-slate-950 grid place-items-center"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg></span>
                    @if($url)<a href="{{ $url }}" class="min-w-0 break-words font-semibold text-white hover:underline">{{ $label }}</a>@else<span class="min-w-0 whitespace-pre-line">{{ $label }}</span>@endif
                </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 py-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3 text-sm">
            <div>&copy; {{ date('Y') }} {{ $company }}. All rights reserved.</div>
            @if($payments = \App\Http\Controllers\HomeController::paymentMethods())
            <div class="flex flex-wrap items-center gap-2">We accept @foreach($payments as $payment)<span class="bg-white text-slate-950 font-bold rounded-md px-3 py-1">{{ $payment }}</span>@endforeach</div>
            @endif
        </div>
    </div>
</footer>
