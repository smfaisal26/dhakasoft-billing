<a href="{{ route('free.show', $slug) }}" class="group bg-[#eef8fc] hover:bg-[#dff1f9] rounded-2xl p-5 flex gap-4 items-start min-w-0 text-slate-950">
    <span class="shrink-0 w-12 h-12 rounded-xl bg-slate-950 text-white grid place-items-center"><svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg></span>
    <span class="min-w-0">
        <span class="block text-xl font-bold leading-snug group-hover:underline">{{ $item['name'] }}</span>
        <span class="block mt-1 text-[17px] text-slate-700">{{ $item['text'] }}</span>
    </span>
</a>
