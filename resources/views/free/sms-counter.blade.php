<div class="grid lg:grid-cols-[1.5fr_1fr] gap-6">
    <div>
        <label for="message" class="text-lg font-bold">Your message</label>
        <textarea id="message" rows="8" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-4 text-lg" placeholder="Type or paste your message here"></textarea>
        <p id="odd" class="mt-2 font-semibold text-rose-800" hidden></p>
    </div>
    <div class="bg-white rounded-2xl p-6 self-start lg:mt-9" aria-live="polite">
        <div class="flex items-baseline gap-2"><span id="parts" class="text-6xl font-bold leading-none">0</span><span class="text-2xl font-bold">SMS</span></div>
        <dl class="mt-5 divide-y divide-slate-200 text-lg">
            @foreach(['length' => 'Characters', 'left' => 'Left in this SMS', 'type' => 'Type', 'limit' => 'Limit per SMS'] as $id => $label)
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-700">{{ $label }}</dt><dd id="{{ $id }}" class="font-bold text-right"></dd></div>
            @endforeach
        </dl>
    </div>
</div>
<script>
(() => {
    // Same rules as App\Services\Sms\MessageParts.
    const gsm = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà", ext = '^{}\\[~]|€';
    const $ = id => document.getElementById(id);
    function update() {
        const text = $('message').value;
        const odd = [...new Set(text)].filter(c => !gsm.includes(c) && !ext.includes(c));
        const unicode = odd.length > 0;
        const length = unicode ? text.length : [...text].reduce((n, c) => n + (ext.includes(c) ? 2 : 1), 0);
        const one = unicode ? 70 : 160, many = unicode ? 67 : 153;
        const parts = length === 0 ? 0 : length <= one ? 1 : Math.ceil(length / many);
        $('parts').textContent = parts;
        $('length').textContent = length;
        $('left').textContent = (parts > 1 ? parts * many : one) - length;
        $('type').textContent = unicode ? 'Bangla / Unicode' : 'English';
        $('limit').textContent = parts > 1 ? `${many} (long message)` : one;
        // An English message that a few symbols made Unicode: say which ones.
        $('odd').hidden = !unicode || /[\u0980-\u09FF]/.test(text);
        $('odd').textContent = `These characters make it a Unicode message, with a limit of 70: ${odd.slice(0, 8).join(' ')}`;
    }
    $('message').addEventListener('input', update);
    update();
})();
</script>
