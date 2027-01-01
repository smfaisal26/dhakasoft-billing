<div class="grid lg:grid-cols-2 gap-6">
    <div class="space-y-5">
        <div>
            <label for="photo" class="text-lg font-bold">Your photo</label>
            <input type="file" id="photo" accept="image/*" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-3 file:mr-4 file:rounded-full file:border-0 file:bg-slate-950 file:px-5 file:py-2.5 file:font-bold file:text-white">
        </div>
        <div>
            <label for="quality" class="text-lg font-bold">Quality: <span id="quality-text"></span></label>
            <input type="range" id="quality" min="10" max="95" step="5" value="75" class="mt-2 block w-full h-8 accent-slate-950">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="width" class="text-lg font-bold">Largest width</label>
                <select id="width" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-3 text-lg">
                    <option value="0">Keep as it is</option>
                    @foreach([1920, 1280, 800, 600, 300] as $width)<option value="{{ $width }}">{{ $width }} px</option>@endforeach
                </select>
            </div>
            <div>
                <label for="format" class="text-lg font-bold">Save as</label>
                <select id="format" class="mt-2 block w-full rounded-xl border border-slate-400 bg-white p-3 text-lg">
                    <option value="image/jpeg">JPG</option>
                    <option value="image/webp">WebP</option>
                </select>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-6 self-start lg:mt-9 text-center">
        <p id="status" class="text-lg text-slate-700" role="status">Your smaller photo will appear here. It stays on your device.</p>
        <div id="result" hidden>
            <img id="preview" alt="Preview of the smaller photo" class="mx-auto max-h-72 max-w-full rounded-lg">
            <p class="mt-4 text-2xl font-bold"><span id="before"></span> → <span id="after"></span></p>
            <p id="saved" class="mt-1 text-lg text-slate-700"></p>
            <a id="download" class="mt-5 inline-block bg-slate-950 hover:bg-slate-800 text-white rounded-full px-6 py-3 font-bold">Download Photo</a>
        </div>
    </div>
</div>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const size = bytes => bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    let photo = null, file = null, url = null, turn = 0;
    function say(text) {
        $('status').textContent = text;
        $('status').hidden = !text;
        $('result').hidden = !!text;
    }
    async function choose() {
        const mine = ++turn;
        photo = null;
        file = $('photo').files[0];
        if (!file) { say('Your smaller photo will appear here. It stays on your device.'); return; }
        say('Working…');
        const image = new Image(), source = URL.createObjectURL(file);
        image.src = source;
        try {
            await image.decode();
            if (mine !== turn) { return; }
            photo = image;
            await compress();
        } catch {
            if (mine === turn) { say('This file cannot be opened as a photo. Please choose a JPG, PNG or WebP picture.'); }
        } finally {
            URL.revokeObjectURL(source);
        }
    }
    async function compress() {
        $('quality-text').textContent = `${$('quality').value}%`;
        if (!photo) { return; }
        const mine = ++turn, type = $('format').value, most = +$('width').value;
        const scale = most && photo.naturalWidth > most ? most / photo.naturalWidth : 1;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(photo.naturalWidth * scale);
        canvas.height = Math.max(1, Math.round(photo.naturalHeight * scale));
        const context = canvas.getContext('2d');
        // JPG has no transparency: without this, see-through parts turn black.
        if (type === 'image/jpeg') { context.fillStyle = '#fff'; context.fillRect(0, 0, canvas.width, canvas.height); }
        context.imageSmoothingQuality = 'high';
        context.drawImage(photo, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(done => canvas.toBlob(done, type, $('quality').value / 100));
        if (mine !== turn) { return; }
        if (!blob) { say('This photo is too large for your browser. Please choose a smaller width.'); return; }
        // Some browsers cannot write WebP and give a PNG instead.
        if (blob.type !== type) { say('Your browser cannot save WebP. Please choose JPG.'); return; }
        if (url) { URL.revokeObjectURL(url); }
        url = URL.createObjectURL(blob);
        $('preview').src = url;
        $('before').textContent = size(file.size);
        $('after').textContent = size(blob.size);
        const less = Math.round((1 - blob.size / file.size) * 100);
        $('saved').textContent = `${less > 0 ? `${less}% smaller` : 'Not smaller than your photo. Try a lower quality or width.'} (${canvas.width} × ${canvas.height} px)`;
        $('download').href = url;
        $('download').download = `${file.name.replace(/\.[^.]*$/, '')}-small.${type === 'image/jpeg' ? 'jpg' : 'webp'}`;
        say('');
    }
    $('photo').addEventListener('change', choose);
    $('quality').addEventListener('input', compress);
    $('width').addEventListener('change', compress);
    $('format').addEventListener('change', compress);
    compress();
    choose();
})();
</script>
