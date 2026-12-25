@extends('layouts.app')
@section('title', 'SMS API')
@section('content')
<h1 class="text-2xl font-bold mb-6">ডেভেলপার API</h1>
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="font-semibold mb-3">API key</h2>
    @if(session('new_key'))
        <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4 mb-4"><div class="text-sm mb-1">নতুন key। এখনই কপি করে রাখুন, পরে আর দেখা যাবে না।</div><code class="break-all font-bold">{{ session('new_key') }}</code></div>
    @elseif($user->sms_api_key_hint)<p class="mb-3 text-sm">চালু আছে: <code>ds_••••{{ $user->sms_api_key_hint }}</code></p>
    @else <p class="mb-3 text-sm text-slate-500">এখনো কোনো key নেই।</p> @endif
    <div class="flex gap-3">
        <form method="POST" action="{{ route('client.sms.api.key') }}" @if($user->sms_api_key_hint) onsubmit="return confirm('পুরোনো key আর কাজ করবে না। নতুন বানাবেন?')" @endif>@csrf<button class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold">নতুন key বানান</button></form>
        @if($user->sms_api_key_hint)<form method="POST" action="{{ route('client.sms.api.key.delete') }}" onsubmit="return confirm('API বন্ধ করবেন?')">@csrf<button class="border rounded-lg px-4 py-2 text-rose-600">বন্ধ করুন</button></form>@endif
    </div>
</div>
<div class="bg-white rounded-xl shadow p-6 space-y-4">
    <h2 class="font-semibold">SMS পাঠানো</h2>
    <pre class="bg-slate-900 text-slate-100 rounded-lg p-4 text-sm overflow-x-auto">curl -X POST {{ route('api.sms.send') }} \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Accept: application/json" \
  -d "to=01712345678,01812345678" \
  --data-urlencode "message=Your OTP is 1234"</pre>
    <div class="overflow-x-auto"><table class="w-full text-sm"><tbody>
        @foreach(['to' => 'নম্বর, একাধিক হলে কমা দিয়ে (আবশ্যক)', 'message' => 'মেসেজ (আবশ্যক)', 'sender_id' => 'অনুমোদিত Sender ID (ঐচ্ছিক)', 'type' => 'transactional বা promotional (ঐচ্ছিক, না দিলে transactional)', 'schedule' => '2026-12-31 10:00 এর মতো, ঢাকা সময় (ঐচ্ছিক)'] as $k => $l)<tr class="border-t"><td class="p-2 font-mono">{{ $k }}</td><td class="p-2">{{ $l }}</td></tr>@endforeach
    </tbody></table></div>
    <pre class="bg-slate-100 rounded-lg p-4 text-sm overflow-x-auto">{"success": true, "id": 12, "recipients": 2, "invalid": 0, "cost": 0.8, "balance": 499.2}</pre>
    <p class="text-sm text-slate-500">cost আর balance টাকায়।</p>
    <h2 class="font-semibold">ব্যালান্স ও রিপোর্ট</h2>
    <pre class="bg-slate-900 text-slate-100 rounded-lg p-4 text-sm overflow-x-auto">GET {{ route('api.sms.balance') }}
GET {{ url('/api/v1/sms/report') }}/{id}</pre>
    <p class="text-sm text-slate-500">key হেডারে (<code>Authorization: Bearer</code> বা <code>X-Api-Key</code>) অথবা POST body-তে <code>api_key</code> হিসেবে দেওয়া যায়। ১০টি পর্যন্ত নম্বরে সাথে সাথে যায়, বেশি হলে এক মিনিটের মধ্যে শুরু হয়।</p>
</div>
@endsection
