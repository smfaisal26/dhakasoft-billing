@php($en = auth()->guest())
<div class="bg-white rounded-2xl shadow p-6 flex flex-col">
    <span class="text-xs uppercase tracking-wide text-indigo-600 font-semibold">{{ $en ? ucfirst($p->type) : $p->typeLabel() }}</span>
    <h2 class="text-xl font-bold mt-1">{{ $p->name }}</h2>
    <div class="mt-3">
        @if($p->price_monthly !== null)<div class="text-3xl font-bold">{{ \App\Services\Billing::money($p->price_monthly) }}<span class="text-base font-normal text-slate-500">/{{ $en ? 'month' : 'মাস' }}</span></div>@endif
        @if($p->price_yearly !== null)<div class="text-slate-600 {{ $p->price_monthly === null ? 'text-3xl font-bold text-slate-800' : '' }}">{{ \App\Services\Billing::money($p->price_yearly) }}<span class="text-base font-normal text-slate-500">/{{ $en ? 'year' : 'বছর' }}</span></div>@endif
    </div>
    <div class="text-sm text-slate-600 mt-4 whitespace-pre-line flex-1">{{ $p->description }}</div>
    <a href="{{ route('client.order', $p) }}" class="mt-6 text-center bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 font-semibold">{{ $en ? 'Order Now' : 'অর্ডার করুন' }}</a>
</div>
