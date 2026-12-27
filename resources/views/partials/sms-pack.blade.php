@php($rows = [
    ['Recharge Amount', preg_replace('/\.00$/', '', \App\Services\Billing::money($pack->price_once))],
    ['SMS Quantity', number_format($pack->smsQuantity())],
    ...($pack->sms_validity ? [['Validity', $pack->sms_validity]] : []),
    ...$pack->descriptionRows(),
])
@php($button = 'mt-6 w-full flex items-center justify-center gap-2 bg-[#fb7a00] hover:bg-[#e06d00] text-white rounded-full px-4 py-2.5 text-sm font-semibold uppercase')
<div class="h-full bg-white rounded-xl border border-amber-300 shadow-sm p-4 pt-5 flex flex-col">
    <div class="text-center">
        <h3 class="text-3xl font-bold text-black leading-tight break-words">{{ $pack->name }}</h3>
        <div class="text-slate-500">{{ $pack->smsKind() }}</div>
        <div class="text-[#e8963a] mt-1"><span class="text-2xl align-top">{{ \App\Models\Setting::get('currency_symbol') }}</span><span class="text-5xl font-bold">{{ \Illuminate\Support\Str::after($pack->smsRateLabel(), \App\Models\Setting::get('currency_symbol')) }}</span> <span class="text-xl">/sms</span></div>
    </div>
    <dl class="mt-5 flex-1 divide-y divide-slate-200 px-1">
        @foreach($rows as [$label, $value])
            <div class="flex justify-between gap-4 py-3.5"><dt>{{ $label }}</dt><dd class="font-bold text-[#1f3f7a] text-right">{{ $value }}</dd></div>
        @endforeach
    </dl>
    @if($confirm ?? false)
        <button class="{{ $button }}">অর্ডার কনফার্ম ও ইনভয়েস তৈরি</button>
    @else
        <a href="{{ route('client.order', $pack) }}" class="{{ $button }}"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM1 2v2h2l3.6 7.6-1.3 2.4C4.5 15.300 5.500 17 7 17h12v-2H7.400l1.100-2h7.500c.7 0 1.400-.4 1.700-1L21.300 5.500A1 1 0 0 0 20.400 4H5.200l-.9-2H1Z"/></svg>Order {{ $pack->name }}</a>
    @endif
</div>
