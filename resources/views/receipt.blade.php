@extends('layouts.app')
@section('title', 'Money Receipt '.$invoice->receiptNumber())
@section('content')
@php($m = fn ($v) => \App\Services\Billing::money($v))
@php($payments = $invoice->payments->where('status', 'completed'))
@php($received = $payments->sum('amount'))
<div class="max-w-[794px] mx-auto">
<div class="no-print flex flex-wrap items-center gap-3 mb-4 text-sm">
    <a href="{{ route($admin ? 'admin.invoices.show' : 'client.invoices.show', $invoice) }}" class="text-indigo-600 mr-auto">&larr; ইনভয়েস {{ $invoice->number }}</a>
    <button type="button" onclick="window.print()" class="bg-white border rounded-lg px-4 py-2">প্রিন্ট</button>
    <button type="button" id="receipt-download" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg px-4 py-2">রিসিট ডাউনলোড (PDF)</button>
</div>
<p id="receipt-error" class="no-print hidden mb-4 rounded-lg bg-rose-100 text-rose-800 px-4 py-3 text-sm">ডাউনলোড হয়নি। "প্রিন্ট" চেপে "Save as PDF" বেছে নিন।</p>

{{-- The PDF is painted from this element at A4 width, so its layout must not depend on the screen size (no sm:, lg:). --}}
<div id="receipt" class="bg-white rounded-xl shadow print:shadow-none px-6 py-8 text-sm">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <img src="{{ asset('images/logo-tagline.png') }}" alt="{{ \App\Models\Setting::get('company_name') }}" width="704" height="204" class="w-56 h-auto mb-3">
            <div class="text-slate-500 whitespace-pre-line">{{ \App\Models\Setting::get('company_address') }}
{{ \App\Models\Setting::get('support_email') ?: \App\Models\Setting::get('company_email') }} {{ \App\Models\Setting::get('company_phone') }}</div>
        </div>
        <div>
            <div class="text-xl font-bold mb-1">MONEY RECEIPT</div>
            <div><span class="text-slate-500">Receipt No:</span> <b>{{ $invoice->receiptNumber() }}</b></div>
            <div><span class="text-slate-500">Date:</span> {{ $invoice->paid_at->format('d M Y') }}</div>
            <div><span class="text-slate-500">Invoice:</span> {{ $invoice->number }}</div>
        </div>
    </div>

    <div class="mt-8">
        <div class="text-slate-500">Received with thanks from</div>
        <div class="text-lg font-bold">{{ $invoice->user->name }}</div>
        @foreach(array_filter([$invoice->user->company, $invoice->user->address, $invoice->user->phone, $invoice->user->email]) as $line)<div class="break-words">{{ $line }}</div>@endforeach
    </div>

    <div class="mt-6 bg-emerald-50 border border-emerald-200 rounded-lg px-5 py-4">
        <div class="text-slate-600">Amount received</div>
        <div class="text-2xl font-bold text-emerald-800">{{ $m($received) }}</div>
        @if(\App\Models\Setting::get('currency') === 'BDT')<div>In words: <b>{{ \App\Services\AmountInWords::taka($received) }}</b></div>@endif
    </div>

    <table class="w-full mt-8">
        <thead><tr class="bg-slate-50"><th class="p-2 text-left">Payment for</th><th class="p-2 text-right">Amount</th></tr></thead>
        <tbody>
        @foreach($invoice->items as $item)<tr class="border-t"><td class="p-2 break-words">{{ $item->description }}</td><td class="p-2 text-right whitespace-nowrap">{{ $m($item->amount) }}</td></tr>@endforeach
        <tr class="border-t font-bold"><td class="p-2 text-right">Invoice total</td><td class="p-2 text-right whitespace-nowrap">{{ $m($invoice->total) }}</td></tr>
        </tbody>
    </table>

    <table class="w-full mt-6">
        <thead><tr class="bg-slate-50"><th class="p-2 text-left">Paid on</th><th class="p-2 text-left">Method</th><th class="p-2 text-left">Transaction ID</th><th class="p-2 text-right">Amount</th></tr></thead>
        <tbody>
        @foreach($payments as $payment)<tr class="border-t"><td class="p-2">{{ $payment->created_at->format('d M Y') }}</td><td class="p-2">{{ $payment->methodLabel() }}</td><td class="p-2 break-all">{{ $payment->trx_id ?: '-' }}</td><td class="p-2 text-right whitespace-nowrap">{{ $m($payment->amount) }}</td></tr>@endforeach
        </tbody>
    </table>

    <div class="mt-10 pt-4 border-t text-slate-500 text-center">This is a computer generated receipt and needs no signature.</div>
</div>
</div>

<script>
(() => {
    const PAGE = { width: 794, height: 1123 }; // A4 in CSS pixels
    const SCALE = 3;

    // Draws the element as the browser laid it out. The browser shapes the text, so Bangla joins correctly.
    function paint(node, ctx, origin) {
        if (node.nodeType === Node.TEXT_NODE) {
            return paintText(node, ctx, origin);
        }
        if (node.nodeType !== Node.ELEMENT_NODE) {
            return;
        }
        const style = getComputedStyle(node);
        const box = node.getBoundingClientRect();
        const x = box.left - origin.left;
        const y = box.top - origin.top;
        const radius = parseFloat(style.borderTopLeftRadius) || 0;
        ctx.beginPath();
        radius ? ctx.roundRect(x, y, box.width, box.height, radius) : ctx.rect(x, y, box.width, box.height);
        ctx.fillStyle = style.backgroundColor;
        ctx.fill();
        const top = parseFloat(style.borderTopWidth);
        if (top && parseFloat(style.borderLeftWidth)) {
            ctx.lineWidth = top;
            ctx.strokeStyle = style.borderTopColor;
            ctx.stroke();
        } else if (top) {
            ctx.fillStyle = style.borderTopColor;
            ctx.fillRect(x, y, box.width, top);
        }
        if (node.tagName === 'IMG') {
            ctx.drawImage(node, x, y, box.width, box.height);
        }
        node.childNodes.forEach(child => paint(child, ctx, origin));
    }

    function paintText(node, ctx, origin) {
        const style = getComputedStyle(node.parentElement);
        const range = document.createRange();
        ctx.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
        ctx.fillStyle = style.color;
        const draw = (text, start) => {
            range.setStart(node, start);
            range.setEnd(node, start + text.length);
            const rects = range.getClientRects();
            if (rects.length > 1 && text.length > 1) { // a long word broken over two lines
                for (const part of new Intl.Segmenter('bn').segment(text)) {
                    if (part.segment === text) {
                        break;
                    }
                    draw(part.segment, start + part.index);
                }
            } else if (rects.length) {
                ctx.fillText(text, rects[0].left - origin.left, rects[0].top - origin.top + ctx.measureText(text).fontBoundingBoxAscent);
            }
        };
        for (const word of node.data.matchAll(/\S+/g)) {
            draw(word[0], word.index);
        }
    }

    // One A4 page holding one JPEG.
    function pdf(jpeg, width, height) {
        const encoder = new TextEncoder();
        const parts = [];
        const offsets = [];
        let size = 0;
        const add = part => {
            const bytes = typeof part === 'string' ? encoder.encode(part) : part;
            parts.push(bytes);
            size += bytes.length;
        };
        const object = (...body) => {
            offsets.push(size);
            add(`${offsets.length} 0 obj\n`);
            body.forEach(add);
            add('\nendobj\n');
        };
        const content = 'q 595.28 0 0 841.89 0 0 cm /Receipt Do Q';
        add('%PDF-1.4\n');
        object('<< /Type /Catalog /Pages 2 0 R >>');
        object('<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
        object('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /XObject << /Receipt 4 0 R >> >> /Contents 5 0 R >>');
        object(`<< /Type /XObject /Subtype /Image /Width ${width} /Height ${height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${jpeg.length} >>\nstream\n`, jpeg, '\nendstream');
        object(`<< /Length ${content.length} >>\nstream\n${content}\nendstream`);
        const xref = size;
        add(`xref\n0 ${offsets.length + 1}\n0000000000 65535 f \n${offsets.map(o => `${String(o).padStart(10, '0')} 00000 n \n`).join('')}`);
        add(`trailer\n<< /Size ${offsets.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`);

        return new Blob(parts, { type: 'application/pdf' });
    }

    async function download() {
        const sheet = document.getElementById('receipt').cloneNode(true);
        sheet.removeAttribute('id');
        sheet.classList.remove('rounded-xl', 'shadow');
        Object.assign(sheet.style, { position: 'absolute', left: '-10000px', top: '0', width: `${PAGE.width}px`, padding: '48px' });
        document.body.append(sheet);
        try {
            await Promise.all([document.fonts.ready, ...[...sheet.querySelectorAll('img')].map(img => img.decode())]);
            const canvas = document.createElement('canvas');
            canvas.width = PAGE.width * SCALE;
            canvas.height = PAGE.height * SCALE;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            const origin = sheet.getBoundingClientRect();
            const fit = Math.min(1, PAGE.height / origin.height); // a very long invoice still fits one page
            ctx.setTransform(SCALE * fit, 0, 0, SCALE * fit, PAGE.width * SCALE * (1 - fit) / 2, 0);
            paint(sheet, ctx, origin);
            const jpeg = await new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('No image')), 'image/jpeg', 0.92));
            const link = document.createElement('a');
            link.href = URL.createObjectURL(pdf(new Uint8Array(await jpeg.arrayBuffer()), canvas.width, canvas.height));
            link.download = @json($invoice->receiptNumber().'.pdf');
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
        } finally {
            sheet.remove();
        }
    }

    const button = document.getElementById('receipt-download');
    button.addEventListener('click', async () => {
        button.disabled = true;
        document.getElementById('receipt-error').classList.add('hidden');
        try {
            await download();
        } catch (error) {
            console.error(error);
            document.getElementById('receipt-error').classList.remove('hidden');
        }
        button.disabled = false;
    });
})();
</script>
@endsection
