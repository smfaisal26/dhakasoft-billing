@extends('layouts.app')
@section('title', $client->name)
@section('content')
<div class="flex flex-wrap justify-between items-start gap-4 mb-6">
    <div><h1 class="text-2xl font-bold">{{ $client->name }} @include('partials.status', ['s' => $client->status])</h1>
        <div class="text-sm text-slate-500">{{ $client->company }} &middot; {{ $client->email }} &middot; {{ $client->phone }}</div></div>
    <div class="flex flex-wrap gap-2"><form method="POST" action="{{ route('admin.clients.login', $client) }}">@csrf<button class="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm font-semibold">ক্লায়েন্ট প্যানেলে লগইন</button></form><a href="{{ route('admin.sms.customers.show', $client) }}" class="border bg-white rounded-lg px-4 py-2 text-sm">{{ config('app.sms_only') ? 'ব্যালান্স ও রেট' : 'BULK SMS' }}</a><a href="{{ route('admin.clients.edit', $client) }}" class="border bg-white rounded-lg px-4 py-2 text-sm">এডিট</a><a href="{{ route('admin.invoices.create', ['user' => $client->id]) }}" class="border bg-white rounded-lg px-4 py-2 text-sm">+ ইনভয়েস</a>@unless($client->isAdmin())<a href="{{ route('admin.clients.delete', $client) }}" class="border border-rose-300 text-rose-700 bg-white rounded-lg px-4 py-2 text-sm">ডিলিট</a>@endunless</div>
</div>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        @unless(config('app.sms_only'))
        <div class="bg-white rounded-xl shadow">
            <div class="p-5 border-b font-semibold">সার্ভিস</div>
            <table class="w-full text-sm">
                @forelse($client->services as $s)
                    <tr class="border-t"><td class="p-3"><a class="text-indigo-600" href="{{ route('admin.services.show', $s) }}">{{ $s->label() }}</a></td><td class="p-3">{{ \App\Services\Billing::money($s->price) }}/{{ $s->billing_cycle }}</td><td class="p-3">{{ $s->next_due_date?->format('d M Y') }}</td><td class="p-3">@include('partials.status', ['s' => $s->status])</td></tr>
                @empty <tr><td class="p-5 text-slate-500">কোনো সার্ভিস নেই।</td></tr> @endforelse
            </table>
        </div>
        @endunless
        <div class="bg-white rounded-xl shadow"><div class="p-5 border-b font-semibold">ইনভয়েস</div>@include('admin._invoices_table', ['invoices' => $client->invoices])</div>
        <div class="bg-white rounded-xl shadow p-5"><div class="font-semibold mb-3">টিকেট</div>
            @forelse($client->tickets as $t)<a href="{{ route('admin.tickets.show', $t) }}" class="flex justify-between py-2 border-t text-sm"><span>#{{ $t->id }} {{ $t->subject }}</span>@include('partials.status', ['s' => $t->status])</a>@empty<p class="text-sm text-slate-500">নেই</p>@endforelse
        </div>
    </div>
    <div class="space-y-6">
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="font-semibold mb-3">নতুন অর্ডার দিন</h3>
        <form method="POST" action="{{ route('admin.clients.services.store', $client) }}" class="space-y-3">@csrf
            <select name="product_id" class="w-full border rounded-lg px-3 py-2">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            @unless(config('app.sms_only'))
            <select name="billing_cycle" class="w-full border rounded-lg px-3 py-2"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select>
            <input name="domain" placeholder="ডোমেইন (ঐচ্ছিক)" class="w-full border rounded-lg px-3 py-2">
            @endunless
            <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">অর্ডার + ইনভয়েস</button>
        </form>
    </div>
    <form id="menus" method="POST" action="{{ route('admin.clients.menus', $client) }}" class="bg-white rounded-xl shadow p-6 space-y-3 scroll-mt-20">@csrf
        <h3 class="font-semibold">এই কাস্টমার যে মেনু পাবে</h3>
        <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="default" @checked(! $client->hasOwnMenus())><span>সবার জন্য যে মেনু (<a href="{{ route('admin.menus') }}" class="text-indigo-600">দেখুন</a>)</span></label>
        <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="own" @checked($client->hasOwnMenus())> আলাদা করে সিলেক্ট করব</label>
        <fieldset id="menu-list" class="space-y-2 disabled:opacity-50" @disabled(! $client->hasOwnMenus())>@include('admin._menu_checkboxes', ['shown' => fn (string $key): bool => $client->hasMenu($key)])</fieldset>
        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">মেনু সেভ</button>
        <p class="text-xs text-slate-500">ইনভয়েস মেনু বন্ধ থাকলেও বকেয়া ইনভয়েস ড্যাশবোর্ড থেকে পে করা যাবে।</p>
    </form>
    <script>document.querySelectorAll('#menus [name=mode]').forEach(el => el.addEventListener('change', () => { document.getElementById('menu-list').disabled = el.value !== 'own'; }));</script>
    </div>
</div>
@endsection
