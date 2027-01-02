@extends('layouts.app')
@section('title', 'SMS পাঠান')
@section('content')
@php($in = 'w-full border rounded-lg px-3 py-2')
<div class="flex justify-between items-center mb-6"><h1 class="text-2xl font-bold">SMS পাঠান</h1><div class="text-sm">ব্যালান্স: <b class="text-indigo-700">{{ \App\Services\Sms\SmsMoney::format($user->sms_balance) }}</b></div></div>
<form method="POST" action="{{ route('client.sms.send') }}" enctype="multipart/form-data" id="sms-form" class="grid lg:grid-cols-3 gap-6">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow p-6 space-y-4">
            <h2 class="font-semibold">১. কাদের পাঠাবেন</h2>
            <div><label for="numbers" class="block text-sm mb-1">মোবাইল নম্বর (প্রতি লাইনে একটা)</label>
                <textarea id="numbers" name="numbers" rows="6" placeholder="01712345678&#10;01812345678&#10;01912345678" class="{{ $in }} font-mono text-sm">{{ old('numbers') }}</textarea>
                <p class="text-xs text-slate-500 mt-1">সর্বোচ্চ {{ $maxTyped }}টি নম্বর (<span id="typed-count">0</span>/{{ $maxTyped }})। এর বেশি হলে নিচে ফাইল বা কন্টাক্ট গ্রুপ দিন।</p></div>
            <div><label for="file" class="block text-sm mb-1">অথবা CSV / TXT ফাইল</label><input id="file" type="file" name="file" accept=".csv,.txt" class="text-sm"><p class="text-xs text-slate-500 mt-1">Excel ফাইল হলে "CSV UTF-8" হিসেবে সেভ করে দিন। নম্বরের পাশে নাম থাকলে মেসেজে {name} বসবে।</p></div>
            @if($groups->isNotEmpty())
                <fieldset><legend class="text-sm mb-2">অথবা কন্টাক্ট গ্রুপ</legend><div class="grid sm:grid-cols-2 gap-2">
                @foreach($groups as $g)
                    <label class="flex items-center gap-2 border rounded-lg px-3 py-2 text-sm"><input type="checkbox" name="groups[]" value="{{ $g->id }}" data-count="{{ $g->contacts_count }}" @checked(in_array($g->id, old('groups', [])))> <span class="truncate">{{ $g->name }}</span><span class="ml-auto text-slate-500">{{ number_format($g->contacts_count) }}</span></label>
                @endforeach
                </div></fieldset>
            @endif
        </div>
        <div class="bg-white rounded-xl shadow p-6 space-y-4">
            <h2 class="font-semibold">২. মেসেজ</h2>
            @if($templates->isNotEmpty())
                <div><label for="template" class="block text-sm mb-1">টেমপ্লেট</label><select id="template" class="{{ $in }}"><option value="">বেছে নিন</option>@foreach($templates as $t)<option value="{{ $t->body }}">{{ $t->name }}</option>@endforeach</select></div>
            @endif
            <div><label for="message" class="block text-sm mb-1">লেখা</label><textarea id="message" name="message" rows="6" maxlength="2000" required class="{{ $in }}">{{ old('message') }}</textarea>
                <div class="flex flex-wrap justify-between gap-2 text-sm mt-1"><span id="counter" class="text-slate-600" aria-live="polite"></span>
                    <span class="flex gap-2"><button type="button" data-insert="{name}" class="text-indigo-600">+ নাম</button><button type="button" data-insert="{phone}" class="text-indigo-600">+ নম্বর</button></span></div></div>
        </div>
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow p-6 space-y-4">
            <h2 class="font-semibold">৩. অপশন</h2>
            <div><label for="sender" class="block text-sm mb-1">Sender ID</label><select id="sender" name="sender" class="{{ $in }}">@unless($senders->contains($defaultSender))<option value="" data-rate="{{ (int) \App\Services\Sms\SmsRates::perPart($user, $defaultMasking) }}">সাধারণ নম্বর থেকে</option>@endunless @foreach($senders as $s)<option data-rate="{{ (int) \App\Services\Sms\SmsRates::perPart($user, \App\Services\Sms\SmsRates::isMasking($s)) }}" @selected(old('sender') === $s)>{{ $s }}</option>@endforeach</select>
                <a href="{{ route('client.sms.senders') }}" class="text-xs text-indigo-600">নিজের ব্র্যান্ড নামের আবেদন করুন</a></div>
            <div><label for="type" class="block text-sm mb-1">SMS-এর ধরন</label><select id="type" name="type" class="{{ $in }}"><option value="promotional" @selected(old('type') === 'promotional')>অফার / প্রচার</option><option value="transactional" @selected(old('type') === 'transactional')>তথ্য / নোটিশ / OTP</option></select>
                <p class="text-xs text-slate-500 mt-1">প্রচারের SMS শুধু {{ \App\Services\Sms\PromoWindow::label() }} সময়ে যায়, অন্য সময়ে দিলে অপেক্ষায় থাকে।</p></div>
            <div><label for="scheduled_at" class="block text-sm mb-1">পরে পাঠাতে চাইলে সময় দিন</label><input id="scheduled_at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="{{ $in }}"></div>
            <div><label for="name" class="block text-sm mb-1">ক্যাম্পেইনের নাম (ঐচ্ছিক)</label><input id="name" name="name" value="{{ old('name') }}" maxlength="100" class="{{ $in }}"></div>
        </div>
        <div class="bg-white rounded-xl shadow p-6">
            @if(\App\Services\Sms\SmsRates::perPart($user, $defaultMasking) === null)<p class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-sm mb-3">SMS-এর রেট এখনো বসানো হয়নি, তাই পাঠানো যাবে না।</p>@endif
            <div class="flex justify-between text-sm mb-1"><span>আনুমানিক নম্বর</span><b id="est-count">0</b></div>
            <div class="flex justify-between text-sm mb-4"><span>আনুমানিক খরচ</span><b id="est-cost">0</b></div>
            <button id="submit" class="w-full bg-indigo-600 text-white rounded-lg px-6 py-3 font-semibold disabled:opacity-60">পাঠান</button>
            <p class="text-xs text-slate-500 mt-2">ব্যর্থ SMS-এর টাকা নিজে থেকেই ফেরত আসে। একই নম্বর দুবার থাকলে একবারই যায়।</p>
        </div>
    </div>
</form>
<script>
(() => {
    // Same rules as App\Services\Sms\MessageParts.
    const gsm = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà", ext = '^{}\\[~]|€';
    const $ = id => document.getElementById(id), message = $('message'), form = $('sms-form');
    let fileText = '';
    function measure(text) {
        let n = 0, unicode = false;
        for (const c of text) { if (gsm.includes(c)) { n++; } else if (ext.includes(c)) { n += 2; } else { unicode = true; break; } }
        if (unicode) { n = text.length; }
        const one = unicode ? 70 : 160, many = unicode ? 67 : 153;
        return { n, unicode, parts: n === 0 ? 0 : n <= one ? 1 : Math.ceil(n / many) };
    }
    function numbers(text) {
        const latin = text.replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d));
        const found = latin.split(/[,;|\t\n\r]/).map(c => c.replace(/\D/g, '').match(/^(?:00)?(?:88)?0?(1[3-9]\d{8})$/)).filter(Boolean);
        return new Set(found.map(m => m[1])).size;
    }
    function update() {
        const m = measure(message.value.replaceAll('{phone}', '01700000000').replaceAll('{name}', '').trim());
        $('counter').textContent = `${m.n} অক্ষর · ${m.parts} SMS · ${m.unicode ? 'বাংলা/Unicode' : 'English'}`;
        const typed = numbers($('numbers').value);
        $('typed-count').textContent = typed;
        $('numbers').setCustomValidity(typed > {{ $maxTyped }} ? 'এখানে সর্বোচ্চ {{ $maxTyped }}টি নম্বর দেওয়া যায়।' : '');
        let count = numbers($('numbers').value + '\n' + fileText);
        form.querySelectorAll('[data-count]:checked').forEach(b => count += +b.dataset.count);
        $('est-count').textContent = count.toLocaleString();
        $('est-cost').textContent = @js(\App\Models\Setting::get('currency_symbol')) + (count * m.parts * +$('sender').selectedOptions[0].dataset.rate / {{ \App\Services\Sms\SmsMoney::UNITS }}).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    // A pasted comma list becomes one number per line.
    $('numbers').addEventListener('change', e => { e.target.value = e.target.value.replace(/\s*[,;|\t]\s*/g, '\n'); });
    $('file').addEventListener('change', async e => { fileText = e.target.files[0] ? await e.target.files[0].text() : ''; update(); });
    $('template')?.addEventListener('change', e => { if (e.target.value) { message.value = e.target.value; update(); } });
    form.querySelectorAll('[data-insert]').forEach(b => b.addEventListener('click', () => { message.setRangeText(b.dataset.insert, message.selectionStart, message.selectionEnd, 'end'); message.focus(); update(); }));
    form.addEventListener('submit', e => {
        if (!confirm(`${$('est-count').textContent}টি নম্বরে পাঠাবেন? আনুমানিক ${$('est-cost').textContent} কাটবে।`)) { e.preventDefault(); return; }
        $('submit').disabled = true;
    });
    window.addEventListener('pageshow', () => { $('submit').disabled = false; });
    update();
})();
</script>
@endsection
