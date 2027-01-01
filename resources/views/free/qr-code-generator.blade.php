<div class="grid lg:grid-cols-[1.5fr_1fr] gap-6">
    <div>
        <label for="text" class="text-lg font-bold">Link or text</label>
        <textarea id="text" rows="4" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-4 text-lg" placeholder="https://yourbusiness.com"></textarea>
        <label for="size" class="mt-5 block text-lg font-bold">Picture size</label>
        <select id="size" class="mt-2 block w-full sm:w-72 rounded-xl border border-slate-400 bg-white p-3 text-lg">
            <option value="300">Small (300 px)</option>
            <option value="600" selected>Medium (600 px)</option>
            <option value="1200">Large (1200 px)</option>
        </select>
    </div>
    <div class="bg-white rounded-2xl p-6 self-start lg:mt-9 text-center">
        <p id="empty" class="text-lg text-slate-700" role="status">Your QR code will appear here.</p>
        <div id="result" hidden>
            <canvas id="code" class="mx-auto w-full max-w-[16rem]" role="img" aria-label="Your QR code"></canvas>
            <div class="mt-5 flex flex-wrap justify-center gap-3 font-bold">
                <button type="button" id="png" class="bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3">Download PNG</button>
                <button type="button" id="svg" class="border-2 border-slate-950 hover:bg-slate-100 rounded-full px-6 py-2.5">SVG</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('assets/qrcode.js') }}"></script>
<script>
(() => {
    const $ = id => document.getElementById(id), border = 4;
    let code = null;
    qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
    function update() {
        const text = $('text').value.trim();
        code = null;
        if (text) {
            try {
                const made = qrcode(0, 'M');
                made.addData(text);
                made.make();
                code = made;
            } catch { /* The text is longer than a QR code can hold. */ }
        }
        $('result').hidden = !code;
        $('empty').hidden = !!code;
        $('empty').textContent = text ? 'This text is too long for a QR code. Please shorten it.' : 'Your QR code will appear here.';
        if (code) { draw(); }
    }
    function draw() {
        const count = code.getModuleCount(), all = count + border * 2, canvas = $('code');
        // Whole pixels for each square keep the edges sharp, so the picture can be a little larger than asked.
        const cell = Math.ceil($('size').value / all);
        canvas.width = canvas.height = cell * all;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = '#000';
        each((x, y) => context.fillRect(x * cell, y * cell, cell, cell));
    }
    function each(callback) {
        const count = code.getModuleCount();
        for (let row = 0; row < count; row++) {
            for (let column = 0; column < count; column++) { if (code.isDark(row, column)) { callback(column + border, row + border); } }
        }
    }
    function save(blob, name) {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    }
    $('text').addEventListener('input', update);
    $('size').addEventListener('change', update);
    $('png').addEventListener('click', () => $('code').toBlob(blob => save(blob, 'qr-code.png')));
    $('svg').addEventListener('click', () => {
        const all = code.getModuleCount() + border * 2, size = $('size').value;
        let path = '';
        each((x, y) => { path += `M${x} ${y}h1v1h-1z`; });
        save(new Blob([`<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${all} ${all}" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h${all}v${all}H0z"/><path d="${path}"/></svg>`], { type: 'image/svg+xml' }), 'qr-code.svg');
    });
    update();
})();
</script>
