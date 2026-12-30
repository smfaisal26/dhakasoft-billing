<a href="{{ route('blog.show', $post) }}" class="group bg-[#eef8fc] rounded-2xl sm:rounded-3xl overflow-hidden flex flex-col min-w-0 text-slate-950">
    <img src="{{ asset('images/'.$post->picture) }}" alt="" width="960" height="600" loading="lazy" class="block w-full aspect-[8/5] object-cover">
    <span class="flex-1 p-5 sm:p-6 flex flex-col">
        <span class="text-sm text-slate-600">{{ $post->published_at->format('j F Y') }}</span>
        <span class="mt-1 text-xl sm:text-2xl font-bold leading-snug group-hover:underline">{{ $post->title }}</span>
        <span class="mt-2 text-[17px] text-slate-700">{{ $post->description }}</span>
    </span>
</a>
