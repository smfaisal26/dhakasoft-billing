@if($unpaidInvoices->isNotEmpty())
<div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-8">
    <h2 class="font-semibold mb-3">পেমেন্ট বাকি আছে</h2>
    @foreach($unpaidInvoices as $inv)
        <div class="flex justify-between items-center py-2 border-t border-amber-200 first:border-0">
            <span>{{ $inv->number }} &middot; ডিউ {{ $inv->due_date->format('d M Y') }} @if($inv->isOverdue()) @include('partials.status', ['s' => 'overdue']) @endif</span>
            <span class="flex items-center gap-3"><b>{{ \App\Services\Billing::money($inv->total) }}</b><a href="{{ route('client.invoices.show', $inv) }}" class="bg-indigo-600 text-white rounded px-3 py-1 text-sm">পে করুন</a></span>
        </div>
    @endforeach
</div>
@endif
