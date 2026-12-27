<div data-item class="flex flex-wrap sm:flex-nowrap items-center gap-2">
    <input name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="255" placeholder="বিবরণ" aria-label="বিবরণ" class="w-full sm:w-auto sm:flex-1 min-w-0 border rounded-lg px-3 py-2">
    <input name="items[{{ $i }}][amount]" value="{{ $item['amount'] ?? '' }}" type="number" step="0.01" placeholder="টাকা" aria-label="টাকা" class="flex-1 sm:flex-none sm:w-32 min-w-0 border rounded-lg px-3 py-2">
    <label class="flex items-center gap-2 text-sm border rounded-lg px-3 py-2 whitespace-nowrap cursor-pointer"><input type="checkbox" name="items[{{ $i }}][sms_topup]" value="1" @checked($item['sms_topup'] ?? false)> Bulk SMS</label>
    <button type="button" data-remove title="আইটেম মুছুন" aria-label="আইটেম মুছুন" class="text-slate-400 hover:text-rose-600 text-xl px-2">&times;</button>
</div>
