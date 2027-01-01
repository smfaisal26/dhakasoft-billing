<div class="max-w-3xl bg-white rounded-2xl p-5 sm:p-8">
    <label for="password" class="text-lg font-bold">Your password</label>
    <output id="password" class="mt-2 block rounded-xl border border-slate-400 p-4 font-mono text-xl sm:text-2xl break-all select-all min-h-[4rem]"></output>
    <p class="mt-2 text-lg">Strength: <b id="strength"></b></p>
    <div class="mt-4 flex flex-wrap gap-3 font-bold">
        <button type="button" id="copy" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">Copy Password</button>
        <button type="button" id="again" class="border-2 border-slate-950 hover:bg-slate-100 rounded-full px-6 py-2.5">Make Another</button>
    </div>
    <label for="length" class="mt-7 block text-lg font-bold">Length: <span id="length-text"></span></label>
    <input type="range" id="length" min="8" max="64" value="16" class="mt-2 block w-full h-8 accent-slate-950">
    <fieldset class="mt-5">
        <legend class="text-lg font-bold">Use these characters</legend>
        <div class="mt-2 grid sm:grid-cols-2 gap-x-6">
            @foreach(['ABCDEFGHIJKLMNOPQRSTUVWXYZ' => 'Capital letters (A-Z)', 'abcdefghijklmnopqrstuvwxyz' => 'Small letters (a-z)', '0123456789 ' => 'Numbers (0-9)', '!@#$%&*?-_+=' => 'Symbols (!@#$%)'] as $characters => $label)
            <label class="flex items-center gap-3 py-2 text-lg"><input type="checkbox" data-set="{{ trim($characters) }}" checked class="w-5 h-5 accent-slate-950">{{ $label }}</label>
            @endforeach
        </div>
    </fieldset>
    <label class="mt-3 pt-3 border-t border-slate-200 flex items-center gap-3 text-lg"><input type="checkbox" id="clear" class="w-5 h-5 accent-slate-950">Leave out look-alikes (O, 0, I, l, 1)</label>
</div>
<script>
(() => {
    const $ = id => document.getElementById(id), boxes = [...document.querySelectorAll('[data-set]')];
    // A fair random number below max: values past the last full round would favour the first characters.
    function random(max) {
        const limit = 2 ** 32 - 2 ** 32 % max, value = new Uint32Array(1);
        do { crypto.getRandomValues(value); } while (value[0] >= limit);
        return value[0] % max;
    }
    function make() {
        const sets = boxes.filter(box => box.checked).map(box => $('clear').checked ? box.dataset.set.replace(/[O0Il1]/g, '') : box.dataset.set);
        const length = +$('length').value, all = sets.join('');
        // Every chosen kind appears at least once. Trying again keeps all such passwords equally likely.
        let password;
        do { password = Array.from({ length }, () => all[random(all.length)]).join(''); } while (!sets.every(set => [...password].some(c => set.includes(c))));
        $('password').textContent = password;
        $('length-text').textContent = length;
        const bits = length * Math.log2(all.length);
        $('strength').textContent = bits < 50 ? 'Weak' : bits < 75 ? 'Good' : 'Strong';
        $('copy').textContent = 'Copy Password';
    }
    boxes.forEach(box => box.addEventListener('change', () => {
        if (!boxes.some(other => other.checked)) { box.checked = true; }
        make();
    }));
    $('length').addEventListener('input', make);
    $('clear').addEventListener('change', make);
    $('again').addEventListener('click', make);
    $('copy').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText($('password').textContent);
            $('copy').textContent = 'Copied';
        } catch {
            getSelection().selectAllChildren($('password'));
            $('copy').textContent = 'Press Ctrl+C to copy';
        }
    });
    make();
})();
</script>
