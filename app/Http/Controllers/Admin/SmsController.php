<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Client\SmsController as ClientSmsController;
use App\Http\Controllers\Controller;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SmsBlock;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\SmsMessage;
use App\Models\SmsSenderId;
use App\Models\SmsTransaction;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Billing;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsDispatcher;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsMoney;
use App\Services\Sms\SmsWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SmsController extends Controller
{
    public const RATE_RULE = 'nullable|numeric|decimal:0,4|between:0.0001,1000';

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
                'topup_month' => InvoiceItem::where('sms_topup', true)->whereHas('invoice', fn ($q) => $q->where('status', 'paid')->where('paid_at', '>=', $month))->sum('amount'),
                'pending_senders' => SmsSenderId::where('status', 'pending')->count(),
                // The SMS site has this page as its dashboard, so what else waits for the admin is here too.
                'pending_payments' => config('app.sms_only') ? Payment::where('gateway', 'manual')->where('status', 'pending')->count() : 0,
                'open_tickets' => config('app.sms_only') ? Ticket::whereIn('status', ['open', 'customer_reply'])->count() : 0,
            ],
            'gateway' => SmsGateway::default(),
            'paused' => SmsGateway::where('active', true)->whereNotNull('paused_reason')->get(),
            'campaigns' => SmsCampaign::withProgress()->with('user', 'firstMessage')->latest('id')->take(8)->get(),
        ]);
    }

    // ---------- Campaigns ----------
    public function campaigns(Request $request): View
    {
        return view('admin.sms.campaigns', [
            'campaigns' => SmsCampaign::withProgress()->with('user', 'firstMessage')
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

        return back()->with('ok', 'ক্যাম্পেইন বাতিল হয়েছে, বাকি টাকা ফেরত গেছে।');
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
        return view('admin.sms.customer', ['customer' => $user] + self::accountData($user));
    }

    /** @return array<string, mixed> what an account sent and how its balance changed */
    public static function accountData(User $user): array
    {
        $user->load('smsParent', 'smsClients');

        return [
            'campaigns' => SmsCampaign::withProgress()->with('user', 'firstMessage')->where('user_id', $user->id)->latest('id')->take(10)->get(),
            'transactions' => SmsTransaction::where('user_id', $user->id)->latest('id')->paginate(20),
        ];
    }

    public function customerUpdate(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'sms_role' => 'required|in:client,reseller',
            'rate_mode' => 'required|in:default,own',
            'sms_rate' => ['exclude_if:rate_mode,default', 'required', ...explode('|', self::RATE_RULE)],
            'sms_masking_rate' => self::RATE_RULE,
        ], ['sms_rate.required' => 'আলাদা রেট দিতে চাইলে প্রতি SMS-এর রেট লিখুন।']);
        $data = ['sms_role' => $request->input('sms_role')];
        foreach (['sms_rate', 'sms_masking_rate'] as $rate) {
            $data[$rate] = $request->input('rate_mode') === 'own' && $request->filled($rate) ? SmsMoney::toUnits($request->input($rate)) : null;
        }
        DB::transaction(function () use ($user, $data) {
            if ($user->sms_role === 'reseller' && $data['sms_role'] === 'client') {
                $user->smsClients()->update(['sms_parent_id' => null]); // they become direct clients
            }
            $user->forceFill($data);
            if ($data['sms_role'] === 'reseller') {
                $user->forceFill(['sms_parent_id' => null]); // a reseller cannot sit under another reseller
            }
            $user->save();
        });

        return back()->with('ok', 'রেট ও অ্যাকাউন্টের ধরন সেভ হয়েছে।');
    }

    /** Give or hide BULK SMS for one account, or let it follow the general setting. */
    public function customerMenu(Request $request, User $user): RedirectResponse
    {
        $menu = $request->validate(['menu' => 'required|in:default,on,off'])['menu'];
        $user->forceFill(['sms_menu' => $menu === 'default' ? null : $menu === 'on'] + ($menu === 'on' ? ['sms_active' => true] : []))->save();

        return back()->with('ok', $user->hasSmsMenu() ? "{$user->name} এখন BULK SMS মেনু পাবে।" : "{$user->name} এখন BULK SMS মেনু পাবে না।");
    }

    public function customerBalance(Request $request, User $user, SmsWallet $wallet): RedirectResponse
    {
        $data = $request->validate(['amount' => 'required|numeric|decimal:0,2|between:0.01,10000000', 'direction' => 'required|in:add,take', 'note' => 'nullable|string|max:150']);
        $amount = SmsMoney::toUnits($data['amount']);
        $add = $data['direction'] === 'add';
        try {
            $wallet->change($user, $add ? $amount : -$amount, 'adjust', $data['note'] ?? ($add ? 'ব্যালান্স যোগ' : 'ব্যালান্স রিফান্ড'));
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', SmsMoney::format($amount).($add ? ' যোগ হয়েছে।' : ' রিফান্ড হয়েছে।').' এখন ব্যালান্স '.SmsMoney::format($user->sms_balance).'।');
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
        return view('admin.sms.gateway-form', ['gateway' => $gateway ?? new SmsGateway]);
    }

    /**
     * The admin gives only the key, the sender IDs and, if needed, the address. The address decides the driver,
     * which knows everything else about the company's API.
     */
    public function gatewaySave(Request $request, ?SmsGateway $gateway = null): RedirectResponse
    {
        $gateway ??= new SmsGateway;
        $old = $gateway->config ?? [];
        $request->merge(['url' => $this->plainUrl($request->input('url')), 'senders' => $this->senderList($request->input('senders'))]);
        $url = $request->input('url') ?? $old['url'] ?? null;
        $sameUrl = $gateway->exists && $url === ($old['url'] ?? null);
        $driver = $url ? SmsGateway::driverFor($url) : $gateway->driver;
        // An API set up field by field before this form existed keeps working on its own address.
        $driver ??= $sameUrl ? $gateway->driver : null;
        $sameHost = $gateway->exists && ($sameUrl || parse_url((string) $url, PHP_URL_HOST) === parse_url((string) ($old['url'] ?? ''), PHP_URL_HOST));
        $savedKey = $sameHost ? $old['api_key'] ?? null : null;

        $data = $request->validate([
            'api_key' => [Rule::requiredIf($driver !== 'test' && blank($savedKey)), 'nullable', 'string', 'max:500'],
            'senders' => [Rule::requiredIf(in_array($driver, ['smsapiv3', 'bulksmsbd'], true)), 'array', 'max:50'],
            'senders.*' => ['string', 'regex:/^[A-Za-z0-9 .&_-]{3,20}$/'],
            'url' => ['nullable', 'url:http,https', 'max:500', function (string $attribute, mixed $value, \Closure $fail) use ($driver) {
                if ($driver === null) {
                    $fail('এই ঠিকানার কোম্পানির API এখনো যুক্ত নেই। ঠিকানাটা ঠিক আছে কিনা দেখুন।');
                }
            }],
        ], ['api_key.required' => 'API key দিন।', 'senders.required' => 'অন্তত একটা Sender ID দিন।', 'senders.*.regex' => 'Sender ID ":input" ঠিক নেই।', 'url.url' => 'API ঠিকানা (URL) ঠিক নেই।']);

        $config = ['api_key' => $data['api_key'] ?? $savedKey, 'senders' => $data['senders'] ?? [], 'url' => $url] + ($driver === 'custom' ? $old : []);
        $config = array_filter($config, fn ($v) => $v !== null);

        DB::transaction(function () use ($request, $gateway, $driver, $config, $url) {
            $isNew = ! $gateway->exists;
            if ($isNew || $gateway->driver !== $driver) {
                $otherCompany = $driver === 'smsapiv3' && $url && ! str_contains($url, 'fastsmsbd.com');
                $gateway->name = $otherCompany ? parse_url($url, PHP_URL_HOST) : SmsGateway::DRIVERS[$driver];
            }
            $gateway->fill([
                'driver' => $driver, 'default_sender' => $config['senders'][0] ?? null, 'config' => $config,
                'active' => $isNew || $request->boolean('active'), 'is_default' => $isNew || $request->boolean('is_default'), 'paused_reason' => null,
            ])->save();
            if ($gateway->is_default) {
                SmsGateway::whereKeyNot($gateway->id)->update(['is_default' => false]);
            }
        });

        return redirect()->route('admin.sms.gateways')->with('ok', 'গেটওয়ে সেভ হয়েছে। এবার একটা টেস্ট SMS পাঠিয়ে দেখুন।');
    }

    /** The address without the "?apikey=(APIKEY)&..." sample that companies print after it. */
    private function plainUrl(mixed $url): ?string
    {
        $url = is_string($url) ? trim(preg_split('/[?#]/', $url)[0]) : '';
        if ($url === '') {
            return null;
        }

        return rtrim(preg_match('#^https?://#i', $url) ? $url : "https://{$url}", '/');
    }

    /** @return list<string> */
    private function senderList(mixed $text): array
    {
        $senders = array_map(fn (string $s) => ltrim(trim($s), '+'), preg_split('/[,\r\n]+/', is_string($text) ? $text : '') ?: []);

        return array_values(array_unique(array_filter($senders, fn (string $s) => $s !== '')));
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
            'sms_rate_client' => self::RATE_RULE,
            'sms_rate_client_masking' => self::RATE_RULE,
            'sms_rate_reseller' => self::RATE_RULE,
            'sms_rate_reseller_masking' => self::RATE_RULE,
            'sms_min_topup' => 'required|integer|min:1|max:1000000',
            'sms_promo_start' => 'required|integer|min:0|max:23',
            'sms_promo_end' => 'required|integer|min:1|max:24|gt:sms_promo_start',
            'sms_blocked_words' => 'nullable|string|max:5000',
        ]);
        Setting::put($data + ['sms_enabled' => $request->boolean('sms_enabled') ? '1' : '0']);

        return back()->with('ok', 'সেটিংস সেভ হয়েছে।');
    }
}
