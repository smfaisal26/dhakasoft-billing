@php($field = 'mt-2 block w-full rounded-xl border border-slate-400 bg-white p-4 text-lg [&[hidden]]:hidden')
<div class="grid lg:grid-cols-[1.5fr_1fr] gap-6">
    <div class="space-y-6">
        <fieldset>
            <legend class="text-lg font-bold">What should the code open?</legend>
            <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach(['link' => 'Website', 'whatsapp' => 'WhatsApp', 'phone' => 'Phone call', 'text' => 'Text'] as $kind => $label)
                <label class="cursor-pointer"><input type="radio" name="kind" value="{{ $kind }}" @checked($loop->first) class="peer sr-only"><span class="block rounded-xl border border-slate-400 bg-white px-3 py-3 text-center font-bold peer-checked:bg-slate-950 peer-checked:text-white peer-checked:border-slate-950 peer-focus-visible:ring-4 peer-focus-visible:ring-[#16a6da]">{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>
        <div>
            <label for="text" id="text-label" class="text-lg font-bold"></label>
            <input id="text" autocomplete="off" class="{{ $field }}">
            <textarea id="long-text" rows="3" aria-labelledby="text-label" class="{{ $field }}" hidden></textarea>
        </div>
        <div class="grid sm:grid-cols-2 gap-6">
            <div>
                <label for="company" class="text-lg font-bold">Company name <span class="font-normal text-slate-700">(optional)</span></label>
                <input id="company" maxlength="40" autocomplete="organization" class="{{ $field }}" placeholder="Shown under the code">
            </div>
            <div>
                <label for="logo" class="text-lg font-bold">Logo <span class="font-normal text-slate-700">(optional)</span></label>
                <input type="file" id="logo" accept="image/*" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-2.5 file:mr-3 file:rounded-full file:border-0 file:bg-slate-950 file:px-4 file:py-2 file:font-bold file:text-white">
                <button type="button" id="no-logo" class="mt-2 font-semibold underline" hidden>Remove logo</button>
                <p id="logo-error" class="mt-2 font-semibold text-rose-800" role="alert" hidden>This file cannot be opened as a picture. Please choose a PNG or JPG logo.</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-6 self-start text-center">
        <p id="empty" class="text-lg text-slate-700" role="status"></p>
        <div id="result" hidden>
            <canvas id="code" class="mx-auto w-full max-w-[18rem]" role="img" aria-label="Your QR code"></canvas>
            <div class="mt-5 flex flex-wrap justify-center gap-3 font-bold">
                <button type="button" id="png" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">Download</button>
                <button type="button" id="svg" class="border-2 border-slate-950 hover:bg-slate-100 rounded-full px-6 py-2.5">SVG for printing</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('assets/qrcode.js') }}"></script>
<script>
(() => {
    const $ = id => document.getElementById(id), border = 4, font = "'Hind Siliguri', Arial, sans-serif";
    const kinds = {
        link: { label: 'Website link', example: 'yourbusiness.com', type: 'url', make: t => /^[a-z][a-z0-9+.-]*:/i.test(t) && !/^[^/]+:\d/.test(t) ? t : `https://${t}` },
        whatsapp: { label: 'WhatsApp number', example: '01700000000', type: 'tel', make: t => number(t) && `https://wa.me/${number(t)}` },
        phone: { label: 'Phone number', example: '01700000000', type: 'tel', make: t => number(t) && `tel:+${number(t)}` },
        text: { label: 'Your text', example: 'Type anything here', make: t => t },
    };
    let code = null, logo = null, layout = null, turn = 0;
    qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];

    // A Bangladeshi mobile number gets its country code. Other numbers need their own.
    function number(text) {
        const digits = text.replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/\D/g, '').replace(/^00/, '');
        const full = /^01[3-9]\d{8}$/.test(digits) ? `88${digits}` : digits;
        return /^[1-9]\d{7,14}$/.test(full) ? full : '';
    }
    const kind = () => document.querySelector('[name=kind]:checked').value;
    const input = () => $(kind() === 'text' ? 'long-text' : 'text');
    function choose() {
        const chosen = kinds[kind()];
        $('text').hidden = kind() === 'text';
        $('long-text').hidden = kind() !== 'text';
        $('text-label').textContent = chosen.label;
        $('text-label').htmlFor = input().id;
        input().placeholder = chosen.example;
        if (chosen.type) { $('text').inputMode = chosen.type; }
        update();
    }
    function update() {
        const typed = input().value.trim(), text = typed && kinds[kind()].make(typed);
        let message = 'Your QR code will appear here.';
        code = null;
        if (typed && !text) {
            message = 'Please type the full number, such as 01700000000.';
        } else if (text) {
            try {
                // "H" lets a phone read the code although the logo covers its middle.
                const made = qrcode(0, logo ? 'H' : 'M');
                made.addData(text);
                made.make();
                code = made;
            } catch {
                message = 'This text is too long for a QR code. Please shorten it.';
            }
        }
        $('result').hidden = !code;
        $('empty').hidden = !!code;
        $('empty').textContent = message;
        if (code) { draw(); }
    }
    function draw() {
        const count = code.getModuleCount(), all = count + border * 2;
        // Whole pixels for each square keep the edges sharp.
        const cell = Math.ceil(1000 / all), width = cell * all, name = $('company').value.trim();
        const canvas = $('code'), context = canvas.getContext('2d');
        let size = width * .085;
        context.font = `700 ${size}px ${font}`;
        if (name) { size *= Math.min(1, width * .88 / context.measureText(name).width); }
        layout = { width, height: Math.round(width + (name ? size * 1.5 : 0)), cell, name, size, baseline: width + size * .35 - cell, logo: null };
        if (logo) {
            // At most 36% by 24% of the code: well under what "H" can repair.
            const inner = count * cell, scale = Math.min(inner * .36 / logo.width, inner * .24 / logo.height), pad = cell;
            const w = logo.width * scale, h = logo.height * scale, middle = width / 2;
            layout.logo = { x: middle - w / 2, y: middle - h / 2, w, h, pad };
        }
        canvas.width = width;
        canvas.height = layout.height;
        context.fillStyle = '#fff';
        context.fillRect(0, 0, width, layout.height);
        context.fillStyle = '#000';
        each((x, y) => context.fillRect(x * cell, y * cell, cell, cell));
        if (layout.logo) {
            const { x, y, w, h, pad } = layout.logo;
            context.fillStyle = '#fff';
            context.fillRect(x - pad, y - pad, w + pad * 2, h + pad * 2);
            context.imageSmoothingQuality = 'high';
            context.drawImage(logo, x, y, w, h);
        }
        if (name) {
            context.fillStyle = '#000';
            context.font = `700 ${size}px ${font}`;
            context.textAlign = 'center';
            context.fillText(name, width / 2, layout.baseline);
        }
    }
    function each(callback) {
        const count = code.getModuleCount();
        for (let row = 0; row < count; row++) {
            for (let column = 0; column < count; column++) { if (code.isDark(row, column)) { callback(column + border, row + border); } }
        }
    }
    async function openLogo() {
        const mine = ++turn, file = $('logo').files[0];
        let opened = null, failed = false;
        if (file) {
            const image = new Image(), source = URL.createObjectURL(file);
            image.src = source;
            try {
                await image.decode();
                const width = image.naturalWidth || 300, height = image.naturalHeight || 300, scale = Math.min(1, 600 / Math.max(width, height));
                opened = Object.assign(document.createElement('canvas'), { width: Math.max(1, Math.round(width * scale)), height: Math.max(1, Math.round(height * scale)) });
                opened.getContext('2d').drawImage(image, 0, 0, opened.width, opened.height);
            } catch { failed = true; }
            URL.revokeObjectURL(source);
        }
        if (mine !== turn) { return; }
        logo = failed ? null : opened;
        if (failed) { $('logo').value = ''; }
        $('logo-error').hidden = !failed;
        $('no-logo').hidden = !logo;
        update();
    }
    function save(blob, name) {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    }
    document.querySelectorAll('[name=kind]').forEach(radio => radio.addEventListener('change', choose));
    ['text', 'long-text', 'company'].forEach(id => $(id).addEventListener('input', update));
    $('logo').addEventListener('change', openLogo);
    $('no-logo').addEventListener('click', () => { $('logo').value = ''; openLogo(); });
    $('png').addEventListener('click', () => $('code').toBlob(blob => save(blob, 'qr-code.png')));
    $('svg').addEventListener('click', () => {
        const { width, height, cell, name, size, baseline, logo: at } = layout;
        const safe = name.replace(/[&<>]/g, c => `&#${c.charCodeAt(0)};`);
        let path = '', extra = '';
        each((x, y) => { path += `M${x * cell} ${y * cell}h${cell}v${cell}h-${cell}z`; });
        if (at) { extra += `<path fill="#fff" d="M${at.x - at.pad} ${at.y - at.pad}h${at.w + at.pad * 2}v${at.h + at.pad * 2}h-${at.w + at.pad * 2}z"/><image x="${at.x}" y="${at.y}" width="${at.w}" height="${at.h}" href="${logo.toDataURL()}"/>`; }
        if (name) { extra += `<text x="${width / 2}" y="${baseline}" text-anchor="middle" font-family="${font}" font-weight="700" font-size="${size}">${safe}</text>`; }
        save(new Blob([`<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}"><path fill="#fff" d="M0 0h${width}v${height}H0z"/><path shape-rendering="crispEdges" d="${path}"/>${extra}</svg>`], { type: 'image/svg+xml' }), 'qr-code.svg');
    });
    choose();
    openLogo();
    // The name is drawn in the website's font once that has loaded.
    document.fonts.addEventListener('loadingdone', () => { if (code) { draw(); } });
})();
</script>
