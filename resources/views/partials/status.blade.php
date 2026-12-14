@php($colors = ['active' => 'bg-emerald-100 text-emerald-800', 'paid' => 'bg-emerald-100 text-emerald-800', 'completed' => 'bg-emerald-100 text-emerald-800', 'answered' => 'bg-emerald-100 text-emerald-800',
 'pending' => 'bg-amber-100 text-amber-800', 'unpaid' => 'bg-amber-100 text-amber-800', 'open' => 'bg-sky-100 text-sky-800', 'customer_reply' => 'bg-orange-100 text-orange-800',
 'suspended' => 'bg-rose-100 text-rose-800', 'failed' => 'bg-rose-100 text-rose-800', 'rejected' => 'bg-rose-100 text-rose-800', 'overdue' => 'bg-rose-100 text-rose-800',
 'cancelled' => 'bg-slate-200 text-slate-600', 'closed' => 'bg-slate-200 text-slate-600', 'inactive' => 'bg-slate-200 text-slate-600'])
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colors[$s] ?? 'bg-slate-100' }}">{{ ucfirst(str_replace('_', ' ', $s)) }}</span>
