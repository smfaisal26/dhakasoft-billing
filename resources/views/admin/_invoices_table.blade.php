<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">নম্বর</th><th class="p-3">ক্লায়েন্ট</th><th class="p-3">তারিখ</th><th class="p-3">ডিউ</th><th class="p-3">মোট</th><th class="p-3">স্ট্যাটাস</th></tr></thead>
    <tbody>
    @forelse($invoices as $inv)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a class="text-indigo-600" href="{{ route('admin.invoices.show', $inv) }}">{{ $inv->number }}</a></td>
            <td class="p-3">{{ $inv->user->name }}</td>
            <td class="p-3">{{ $inv->issue_date->format('d M Y') }}</td>
            <td class="p-3">{{ $inv->due_date->format('d M Y') }}</td>
            <td class="p-3">{{ \App\Services\Billing::money($inv->total) }}</td>
            <td class="p-3">@include('partials.status', ['s' => $inv->isOverdue() ? 'overdue' : $inv->status])@if($inv->hasReceipt()) <a href="{{ route('admin.invoices.receipt', $inv) }}" class="ml-2 whitespace-nowrap text-indigo-600">মানি রিসিট</a>@endif</td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-6 text-center text-slate-500">কোনো ইনভয়েস নেই।</td></tr>
    @endforelse
    </tbody>
</table>
