{{-- The balance form and the rate form of one account. Needs $customer. --}}
@php($in = 'w-full border rounded-lg px-3 py-2')
@php($money = \App\Services\Sms\SmsMoney::class)
@php($rates = \App\Services\Sms\SmsRates::class)
@php($mode = old('rate_mode', $customer->sms_rate || $customer->sms_masking_rate ? 'own' : 'default'))
<form method="POST" action="{{ route('admin.sms.customers.balance', $customer) }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
    <div><h2 class="font-semibold">ব্যালান্স</h2><div class="text-3xl font-bold text-indigo-700">{{ $money::format($customer->sms_balance) }}</div></div>
    <div><label for="amount" class="block text-sm mb-1">টাকার পরিমাণ</label><input id="amount" type="number" name="amount" min="0.01" step="0.01" required placeholder="500" class="{{ $in }}"></div>
    <div><label for="note" class="block text-sm mb-1">নোট (কাস্টমারও দেখবে)</label><input id="note" name="note" maxlength="150" class="{{ $in }}"></div>
    <div class="flex gap-2"><button name="direction" value="add" class="flex-1 bg-indigo-600 text-white rounded-lg py-2 font-semibold">যোগ করুন</button><button name="direction" value="take" class="flex-1 border border-rose-300 text-rose-700 rounded-lg py-2 font-semibold">রিফান্ড</button></div>
    <p class="text-xs text-slate-500">রিফান্ড করলে SMS ব্যালান্স থেকে টাকা কমে। টাকাটা কাস্টমারকে আপনি নিজে ফেরত দেবেন।</p>
</form>
<form method="POST" action="{{ route('admin.sms.customers.update', $customer) }}" class="bg-white rounded-xl shadow p-5 space-y-3">@csrf
    <h2 class="font-semibold">রেট ও অ্যাকাউন্টের ধরন</h2>
    <label class="flex items-start gap-2 text-sm"><input type="radio" name="rate_mode" value="default" class="mt-1" @checked($mode === 'default')><span>সবার জন্য যে রেট<span class="block text-xs text-slate-500">প্রতি SMS {{ $rates::shared($customer, false) }}, ব্র্যান্ড নামে {{ $rates::shared($customer, true) }}</span></span></label>
    <label class="flex items-start gap-2 text-sm"><input type="radio" name="rate_mode" value="own" class="mt-1" @checked($mode === 'own')><span>এই ক্লায়েন্টের আলাদা রেট</span></label>
    <div id="own-rates" class="grid grid-cols-2 gap-2">@foreach(['sms_rate' => 'প্রতি SMS (টাকা)', 'sms_masking_rate' => 'ব্র্যান্ড নামে (টাকা)'] as $f => $l)<div><label for="{{ $f }}" class="block text-xs mb-1">{{ $l }}</label><input id="{{ $f }}" type="number" step="0.0001" min="0" name="{{ $f }}" value="{{ old($f, $customer->$f ? $money::toTaka($customer->$f) : '') }}" class="{{ $in }}"></div>@endforeach</div>
    <div><label for="sms_role" class="block text-sm mb-1">অ্যাকাউন্টের ধরন</label><select id="sms_role" name="sms_role" class="{{ $in }}"><option value="client" @selected(! $customer->isSmsReseller())>ক্লায়েন্ট</option><option value="reseller" @selected($customer->isSmsReseller())>রিসেলার (নিজের ক্লায়েন্ট বানাতে পারবে)</option></select></div>
    <button class="w-full bg-indigo-600 text-white rounded-lg py-2 font-semibold">সেভ করুন</button>
</form>
<script>
(() => {
    const show = () => document.getElementById('own-rates').classList.toggle('hidden', document.querySelector('[name=rate_mode]:checked').value !== 'own');
    document.querySelectorAll('[name=rate_mode]').forEach(el => el.addEventListener('change', show));
    show();
})();
</script>
