<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">প্রোডাক্ট</th><th class="p-3">ডোমেইন</th><th class="p-3">দাম</th><th class="p-3">পরবর্তী ডিউ</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($services as $s)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('client.services.show', $s) }}">{{ $s->product->name }}</a></td>
            <td class="p-3">{{ $s->domain ?? '-' }}</td>
            <td class="p-3">{{ \App\Services\Billing::money($s->price) }} / {{ $s->billing_cycle === 'yearly' ? 'বছর' : 'মাস' }}</td>
            <td class="p-3">{{ $s->next_due_date?->format('d M Y') }}</td>
            <td class="p-3">@include('partials.status', ['s' => $s->status])</td>
        </tr>
    @empty
        <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো সার্ভিস নেই।</td></tr>
    @endforelse
    </tbody>
</table>
