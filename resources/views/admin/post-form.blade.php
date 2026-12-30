@extends('layouts.app')
@section('title', 'ব্লগ পোস্ট')
@section('content')
@php($status = old('status', $post->published_at ? 'published' : 'draft'))
<div class="max-w-3xl mx-auto bg-white rounded-xl shadow p-5 sm:p-8">
    <div class="flex items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">{{ $post->exists ? 'পোস্ট এডিট' : 'নতুন পোস্ট' }}</h1>
        @if($post->exists)<a href="{{ route('blog.show', $post) }}" target="_blank" class="text-indigo-600 text-sm">পোস্ট দেখুন ↗</a>@endif
    </div>
    <form method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="space-y-5">@csrf
        <div><label for="title" class="block text-sm mb-1">শিরোনাম</label><input id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="150" class="w-full border rounded-lg px-3 py-2 text-lg font-semibold"></div>
        <div>
            <label for="description" class="block text-sm mb-1">ছোট বিবরণ</label>
            <textarea id="description" name="description" rows="2" required maxlength="300" class="w-full border rounded-lg px-3 py-2">{{ old('description', $post->description) }}</textarea>
            <p class="text-xs text-slate-500">Google আর ব্লগের তালিকায় দেখায়। ১৫০ অক্ষরের কাছাকাছি রাখুন। এখন: <b id="description-count"></b></p>
        </div>
        <div>
            <label for="body" class="block text-sm mb-1">লেখা</label>
            <div class="flex flex-wrap gap-2 mb-2 text-sm font-semibold">
                @foreach(['heading' => 'হেডিং', 'bold' => 'বোল্ড', 'list' => 'তালিকা', 'link' => 'লিংক'] as $format => $label)
                <button type="button" data-format="{{ $format }}" class="border rounded-lg px-3 py-1.5 hover:bg-slate-50">{{ $label }}</button>
                @endforeach
            </div>
            <textarea id="body" name="body" rows="20" required class="w-full border rounded-lg px-3 py-2 leading-relaxed">{{ old('body', $post->body) }}</textarea>
            <p class="text-xs text-slate-500">লেখা সিলেক্ট করে ওপরের বাটন চাপুন। চিহ্নগুলো (## বা **) ওয়েবসাইটে দেখা যাবে না।</p>
        </div>
        <fieldset class="rounded-lg bg-slate-50 p-4 space-y-3">
            <legend class="sr-only">ছবি</legend>
            <div class="flex flex-wrap items-center gap-4">
                <img id="picture" src="{{ asset('images/'.$post->picture) }}" alt="পোস্টের ছবি" class="w-40 aspect-[8/5] object-cover rounded-lg">
                <div class="flex-1 min-w-[14rem] space-y-3">
                    <div><label for="upload" class="block text-sm mb-1">নিজের ছবি দিন</label><input id="upload" name="upload" type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-sm"></div>
                    <div><label for="photo" class="block text-sm mb-1">অথবা ওয়েবসাইটের ছবি নিন</label><select id="photo" name="photo" class="w-full border rounded-lg px-3 py-2">
                        @if($post->upload())<option value="" data-url="{{ asset('images/'.$post->picture) }}">এখনকার ছবিটাই থাকুক</option>@endif
                        @foreach($photos as $path => $name)<option value="{{ $path }}" data-url="{{ asset('images/'.$path) }}" @selected(old('photo', $post->picture) === $path)>{{ $name }}</option>@endforeach
                    </select></div>
                </div>
            </div>
        </fieldset>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label for="status" class="block text-sm mb-1">অবস্থা</label><select id="status" name="status" class="w-full border rounded-lg px-3 py-2"><option value="draft">খসড়া (কেউ দেখবে না)</option><option value="published" @selected($status === 'published')>প্রকাশ করুন</option></select></div>
            <div><label for="published_at" class="block text-sm mb-1">প্রকাশের সময় (খালি = এখনই)</label><input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="w-full border rounded-lg px-3 py-2"></div>
        </div>
        <p class="text-xs text-slate-500 !mt-1">সামনের কোনো তারিখ দিলে পোস্টটা সেই সময়ে নিজে থেকে প্রকাশ হবে।</p>
        <div>
            <label for="slug" class="block text-sm mb-1">লিংক (খালি রাখলে শিরোনাম থেকে হবে)</label>
            <div class="flex items-center border rounded-lg overflow-hidden"><span class="bg-slate-50 px-3 py-2 text-slate-500 text-sm">/blog/</span><input id="slug" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="150" class="flex-1 min-w-0 px-3 py-2"></div>
            @if($post->isPublished())<p class="text-xs text-amber-700">প্রকাশের পরে লিংক বদলালে আগের লিংক আর খুলবে না।</p>@endif
        </div>
        <button class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold">সেভ</button>
    </form>
    @if($post->exists)
        <form method="POST" action="{{ route('admin.posts.delete', $post) }}" class="mt-4" onsubmit="return confirm('পোস্টটা মুছে ফেলবেন?')">@csrf<button class="text-rose-600 text-sm">পোস্ট মুছুন</button></form>
    @endif
</div>
<script>
(() => {
    const byId = id => document.getElementById(id);
    const body = byId('body'), description = byId('description'), picture = byId('picture');

    const count = () => { byId('description-count').textContent = description.value.length; };
    description.addEventListener('input', count);
    count();

    const formats = {
        heading: text => '## ' + (text || 'Heading'),
        bold: text => '**' + (text || 'text') + '**',
        list: text => (text || 'Item').split('\n').map(line => '- ' + line).join('\n'),
        link: text => '[' + (text || 'text') + '](https://)',
    };
    document.querySelectorAll('[data-format]').forEach(button => button.addEventListener('click', () => {
        const start = body.selectionStart;
        const block = ['heading', 'list'].includes(button.dataset.format);
        const before = block && start > 0 ? '\n'.repeat(Math.max(0, 2 - body.value.slice(0, start).match(/\n*$/)[0].length)) : '';
        const text = before + formats[button.dataset.format](body.value.slice(start, body.selectionEnd));
        body.focus();
        body.setRangeText(text, start, body.selectionEnd, 'end');
    }));

    byId('photo').addEventListener('change', function () {
        byId('upload').value = '';
        picture.src = this.selectedOptions[0].dataset.url;
    });
    // Phone photos are several MB. Make them smaller here, so that the upload fits and the page stays fast.
    byId('upload').addEventListener('change', async function () {
        const file = this.files[0];
        if (! file) { return; }
        try {
            const image = await createImageBitmap(file);
            const scale = Math.min(1, 1600 / image.width);
            const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(image.width * scale), height: Math.round(image.height * scale) });
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', 0.85));
            if (blob && this.files[0] === file) {
                const files = new DataTransfer();
                files.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                this.files = files.files;
            }
        } catch (error) {
            console.log('The picture is sent as it is.', error);
        }
        if (this.files[0]) { picture.src = URL.createObjectURL(this.files[0]); }
    });
})();
</script>
@endsection
