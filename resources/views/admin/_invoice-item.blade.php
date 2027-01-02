<div data-item class="flex flex-wrap lg:flex-nowrap items-end gap-2 border-b lg:border-0 pb-3 lg:pb-0">
    <label class="w-full lg:w-auto lg:flex-1 min-w-0 text-xs text-slate-500">বিবরণ
        <input name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="255" class="block w-full mt-1 border rounded-lg px-3 py-2 text-base text-slate-800"></label>
    <label class="w-20 lg:w-24 text-xs text-slate-500">Qty
        <input data-quantity name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" type="number" min="0.01" step="0.01" class="block w-full mt-1 border rounded-lg px-3 py-2 text-base text-slate-800"></label>
    <label class="grow basis-24 lg:grow-0 lg:basis-28 min-w-0 text-xs text-slate-500">Rate
        <input data-rate name="items[{{ $i }}][rate]" value="{{ $item['rate'] ?? '' }}" type="number" step="0.0001" class="block w-full mt-1 border rounded-lg px-3 py-2 text-base text-slate-800"></label>
    <div class="grow basis-28 lg:grow-0 lg:basis-32 min-w-0 text-xs text-slate-500 text-right">Amount
        <div data-amount class="mt-1 border border-transparent py-2 text-base font-semibold text-slate-800 whitespace-nowrap"></div></div>
    @unless(config('app.sms_url'))<label class="flex items-center gap-2 text-sm border rounded-lg px-3 py-2.5 whitespace-nowrap cursor-pointer"><input type="checkbox" name="items[{{ $i }}][sms_topup]" value="1" @checked($item['sms_topup'] ?? false)> Bulk SMS</label>@endunless
    <button type="button" data-remove title="আইটেম মুছুন" aria-label="আইটেম মুছুন" class="ml-auto lg:ml-0 text-slate-400 hover:text-rose-600 text-xl px-2 py-1.5">&times;</button>
</div>
