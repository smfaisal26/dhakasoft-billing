<div class="overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-3">সময়</th><th class="p-3">ধরন</th><th class="p-3">বিবরণ</th><th class="p-3 text-right">টাকা</th><th class="p-3 text-right">ব্যালান্স</th></tr></thead>
    <tbody>
    @forelse($transactions as $t)
        <tr class="border-t">
            <td class="p-3 whitespace-nowrap">{{ $t->created_at->format('d M, h:i A') }}</td>
            <td class="p-3">{{ \App\Models\SmsTransaction::TYPES[$t->type] ?? $t->type }}</td>
            <td class="p-3">{{ $t->description }}</td>
            <td class="p-3 text-right font-semibold {{ $t->amount > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $t->amount > 0 ? '+' : '' }}{{ \App\Services\Sms\SmsMoney::format($t->amount) }}</td>
            <td class="p-3 text-right">{{ \App\Services\Sms\SmsMoney::format($t->balance_after) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো লেনদেন নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@if($transactions->hasPages())<div class="p-4 border-t">{{ $transactions->links() }}</div>@endif
