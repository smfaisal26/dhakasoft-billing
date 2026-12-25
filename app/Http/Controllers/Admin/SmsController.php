<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Client\SmsController as ClientSmsController;
use App\Http\Controllers\Controller;
use App\Models\InvoiceItem;
use App\Models\Setting;
use App\Models\SmsBlock;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\SmsMessage;
use App\Models\SmsPackage;
use App\Models\SmsSenderId;
use App\Models\SmsTransaction;
use App\Models\User;
use App\Services\Billing;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsCredits;
use App\Services\Sms\SmsDispatcher;
use App\Services\Sms\SmsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SmsController extends Controller
{
    public function index(): View
    {
        $month = now()->startOfMonth();

        return view('admin.sms.index', [
            'stats' => [
                'today' => SmsMessage::where('status', 'sent')->where('attempted_at', '>=', today())->count(),
                'month' => SmsMessage::where('status', 'sent')->where('attempted_at', '>=', $month)->count(),
                'failed_today' => SmsMessage::whereIn('status', ['failed', 'unknown'])->where('attempted_at', '>=', today())->count(),
                'queued' => SmsMessage::where('status', 'queued')->count(),
                'held' => User::sum('sms_balance'),
                'sales_month' => InvoiceItem::whereNotNull('sms_credits')->whereHas('invoice', fn ($q) => $q->where('status', 'paid')->where('paid_at', '>=', $month))->sum('amount'),
                'pending_senders' => SmsSenderId::where('status', 'pending')->count(),
            ],
            'gateway' => SmsGateway::default(),
            'paused' => SmsGateway::where('active', true)->whereNotNull('paused_reason')->get(),
            'campaigns' => SmsCampaign::withProgress()->with('user')->latest('id')->take(8)->get(),
        ]);
    }

    // ---------- Campaigns ----------
    public function campaigns(Request $request): View
    {
        return view('admin.sms.campaigns', [
            'campaigns' => SmsCampaign::withProgress()->with('user')
                ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->query('user')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function campaign(Request $request, SmsCampaign $campaign): View
    {
        return view('client.sms.campaign', ClientSmsController::campaignData($request, $campaign) + ['admin' => true]);
    }

    public function campaignCancel(SmsCampaign $campaign, SmsDispatcher $dispatcher): RedirectResponse
    {
        try {
            $dispatcher->cancel($campaign);
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', 'ক্যাম্পেইন বাতিল হয়েছে, বাকি ক্রেডিট ফেরত গেছে।');
    }

    // ---------- Customers ----------
    public function customers(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.sms.customers', [
            'customers' => User::with('smsParent')->withCount('smsClients')
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
                ->when($request->query('role') === 'reseller', fn ($q) => $q->where('sms_role', 'reseller'))
                ->orderByDesc('sms_balance')->orderBy('name')->paginate(30)->withQueryString(),
        ]);
    }

    public function customer(User $user): View
    {
        return view('admin.sms.customer', [
            'customer' => $user->load('smsParent', 'smsClients'),
            'campaigns' => SmsCampaign::withProgress()->with('user')->where('user_id', $user->id)->latest('id')->take(10)->get(),
            'transactions' => SmsTransaction::where('user_id', $user->id)->latest('id')->paginate(20),
        ]);
    }

    public function customerUpdate(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['sms_role' => 'required|in:client,reseller']);
        DB::transaction(function () use ($request, $user, $data) {
            if ($user->sms_role === 'reseller' && $data['sms_role'] === 'client') {
                $user->smsClients()->update(['sms_parent_id' => null]); // they become direct clients
            }
            $user->forceFill($data + ['sms_active' => $request->boolean('sms_active')]);
            if ($data['sms_role'] === 'reseller') {
                $user->forceFill(['sms_parent_id' => null]); // a reseller cannot sit under another reseller
            }
            $user->save();
        });

        return back()->with('ok', 'অ্যাকাউন্ট আপডেট হয়েছে।');
    }

    public function customerCredits(Request $request, User $user, SmsCredits $credits): RedirectResponse
    {
        $data = $request->validate(['credits' => 'required|integer|not_in:0|between:-100000000,100000000', 'note' => 'nullable|string|max:150']);
        try {
            $credits->change($user, (int) $data['credits'], 'adjust', $data['note'] ?? 'অ্যাডমিন সমন্বয়');
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', 'ক্রেডিট আপডেট হয়েছে।');
    }

    // ---------- Packages ----------
    public function packages(): View
    {
        return view('admin.sms.packages', ['packages' => SmsPackage::orderBy('audience')->orderBy('sort')->orderBy('credits')->get()]);
    }

    public function packageForm(?SmsPackage $package = null): View
    {
        return view('admin.sms.package-form', ['package' => $package ?? new SmsPackage(['audience' => 'client', 'active' => true, 'sort' => 0])]);
    }

    public function packageSave(Request $request, ?SmsPackage $package = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'audience' => 'required|in:client,reseller',
            'credits' => 'required|integer|min:1|max:100000000',
            'price' => 'required|numeric|min:1|max:100000000',
            'sort' => 'nullable|integer|min:0',
        ]);
        $data['sort'] ??= 0;
        ($package ?? new SmsPackage)->fill($data + ['active' => $request->boolean('active')])->save();

        return redirect()->route('admin.sms.packages')->with('ok', 'প্যাকেজ সেভ হয়েছে।');
    }

    // ---------- Sender IDs ----------
    public function senders(): View
    {
        return view('admin.sms.senders', [
            'senders' => SmsSenderId::with('user', 'gateway')->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')->paginate(30),
            'gateways' => SmsGateway::where('active', true)->get(),
        ]);
    }

    public function senderUpdate(Request $request, SmsSenderId $sender, Billing $billing): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'gateway_id' => 'nullable|exists:sms_gateways,id',
            'admin_note' => 'nullable|string|max:250',
        ]);
        $changed = $sender->status !== $data['status'];
        $sender->update($data);
        if ($changed) {
            $billing->notify($sender->user, "Sender ID {$sender->sender} {$sender->status}",
                "Dear {$sender->user->name},\n\nYour SMS sender ID \"{$sender->sender}\" has been {$sender->status}.".($sender->admin_note ? "\nNote: {$sender->admin_note}" : '')."\n\n".route('client.sms.senders'));
        }

        return back()->with('ok', 'Sender ID আপডেট হয়েছে।');
    }

    // ---------- Gateways ----------
    public function gateways(): View
    {
        return view('admin.sms.gateways', ['gateways' => SmsGateway::orderByDesc('is_default')->orderBy('id')->get()]);
    }

    public function gatewayForm(?SmsGateway $gateway = null): View
    {
        return view('admin.sms.gateway-form', ['gateway' => $gateway ?? new SmsGateway(['driver' => 'custom', 'active' => true, 'is_default' => ! SmsGateway::where('is_default', true)->exists()])]);
    }

    public function gatewaySave(Request $request, ?SmsGateway $gateway = null): RedirectResponse
    {
        $gateway ??= new SmsGateway;
        $custom = $request->input('driver') === 'custom';
        $old = $gateway->config ?? [];
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'driver' => ['required', Rule::in(array_keys(SmsGateway::DRIVERS))],
            'default_sender' => [Rule::requiredIf($request->input('driver') === 'bulksmsbd'), 'nullable', 'string', 'max:20'],
            'api_key' => [Rule::requiredIf(in_array($request->input('driver'), ['bulksmsbd', 'alpha'], true) && empty($old['api_key'])), 'nullable', 'string', 'max:500'],
            'url' => [Rule::requiredIf($custom), 'nullable', 'url:http,https', 'max:500'],
            'method' => [Rule::requiredIf($custom), 'nullable', 'in:GET,POST,JSON'],
            'params' => [Rule::requiredIf($custom), 'nullable', 'string', 'max:3000'],
            'headers' => 'nullable|string|max:2000',
            'success_text' => [Rule::requiredIf($custom), 'nullable', 'string', 'max:200'],
        ], ['success_text.required' => 'সফল হলে API কী লেখে সেটা দিন।', 'default_sender.required' => 'BulkSMSBD-তে Sender ID (নম্বর বা নাম) দিতেই হবে।']);

        if ($custom && (! str_contains($data['params'], '{message}') || ! preg_match('/\{to(_local)?\}/', $data['params']))) {
            return back()->withInput($request->except('api_key'))->withErrors(['params' => 'প্যারামিটারে {to} (বা {to_local}) আর {message} থাকতে হবে।']);
        }
        $config = $custom ? array_intersect_key($data, array_flip(['url', 'method', 'params', 'headers', 'success_text'])) : [];
        $config['api_key'] = $data['api_key'] ?? ($gateway->driver === $data['driver'] ? $old['api_key'] ?? null : null);

        DB::transaction(function () use ($request, $gateway, $data, $config) {
            $gateway->fill([
                'name' => $data['name'], 'driver' => $data['driver'], 'default_sender' => $data['default_sender'] ?? null, 'config' => $config,
                'active' => $request->boolean('active'), 'is_default' => $request->boolean('is_default'), 'paused_reason' => null,
            ])->save();
            if ($gateway->is_default) {
                SmsGateway::whereKeyNot($gateway->id)->update(['is_default' => false]);
            }
        });

        return redirect()->route('admin.sms.gateways')->with('ok', 'গেটওয়ে সেভ হয়েছে। এবার একটা টেস্ট SMS পাঠিয়ে দেখুন।');
    }

    public function gatewayTest(Request $request, SmsGateway $gateway): RedirectResponse
    {
        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            return back()->with('err', 'টেস্টের জন্য সঠিক মোবাইল নম্বর দিন।');
        }
        $result = $gateway->driver()->send([['phone' => $phone, 'body' => 'Test SMS from '.Setting::get('company_name')]], $gateway->default_sender)[0];

        return $result->status === 'sent'
            ? back()->with('ok', $gateway->driver === 'test' ? 'টেস্ট মোড ঠিক আছে (আসল SMS যায়নি)।' : "গেটওয়ে SMS গ্রহণ করেছে। {$phone} নম্বরে এসেছে কিনা দেখুন।")
            : back()->with('err', 'টেস্ট ব্যর্থ: '.$result->error);
    }

    public function gatewayBalance(SmsGateway $gateway): RedirectResponse
    {
        try {
            $balance = $gateway->driver()->balance();
        } catch (\Throwable) {
            $balance = null;
        }

        return $balance === null ? back()->with('err', 'এই গেটওয়ের ব্যালান্স জানা যায়নি।') : back()->with('ok', "{$gateway->name} ব্যালান্স: {$balance}");
    }

    public function gatewayResume(SmsGateway $gateway): RedirectResponse
    {
        $gateway->update(['paused_reason' => null]);

        return back()->with('ok', 'গেটওয়ে আবার চালু হয়েছে। আটকে থাকা SMS এক মিনিটের মধ্যে যাওয়া শুরু করবে।');
    }

    // ---------- Blocked numbers ----------
    public function blocks(): View
    {
        return view('admin.sms.blocks', ['blocks' => SmsBlock::whereNull('user_id')->latest('id')->paginate(50)]);
    }

    public function blockStore(Request $request): RedirectResponse
    {
        $request->validate(['phones' => 'required|string|max:100000', 'reason' => 'nullable|string|max:150']);
        $phones = array_keys(PhoneNumber::parseList($request->input('phones'))['contacts']);
        foreach ($phones as $phone) {
            SmsBlock::firstOrCreate(['user_id' => null, 'phone' => (string) $phone], ['reason' => $request->input('reason')]);
        }

        return back()->with($phones ? 'ok' : 'err', $phones ? count($phones).'টি নম্বর ব্লক করা হয়েছে।' : 'সঠিক মোবাইল নম্বর দিন।');
    }

    public function blockDelete(SmsBlock $block): RedirectResponse
    {
        abort_unless($block->user_id === null, 404);
        $block->delete();

        return back()->with('ok', 'ব্লক তুলে নেওয়া হয়েছে।');
    }

    // ---------- Settings ----------
    public function settings(): View
    {
        return view('admin.sms.settings');
    }

    public function settingsSave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sms_masking_rate' => 'required|integer|min:1|max:20',
            'sms_promo_start' => 'required|integer|min:0|max:23',
            'sms_promo_end' => 'required|integer|min:1|max:24|gt:sms_promo_start',
            'sms_blocked_words' => 'nullable|string|max:5000',
        ]);
        Setting::put($data + ['sms_enabled' => $request->boolean('sms_enabled') ? '1' : '0']);

        return back()->with('ok', 'সেটিংস সেভ হয়েছে।');
    }
}
