<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SmsCampaign;
use App\Models\SmsContact;
use App\Models\SmsGateway;
use App\Models\SmsGroup;
use App\Models\SmsMessage;
use App\Models\SmsSenderId;
use App\Models\SmsTemplate;
use App\Models\SmsTransaction;
use App\Services\Billing;
use App\Services\Meta\MetaTracking;
use App\Services\Sms\CampaignBuilder;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsDispatcher;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsMoney;
use App\Services\Sms\SmsRates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SmsController extends Controller
{
    /** Numbers typed in the box on the send page. Files and contact groups have their own, larger limit. */
    public const MAX_TYPED_NUMBERS = 50;

    public function index(Request $request): View
    {
        $user = $request->user();
        $mine = fn () => SmsMessage::whereIn('campaign_id', SmsCampaign::where('user_id', $user->id)->select('id'));

        return view('client.sms.index', [
            'user' => $user,
            'unpaidInvoices' => config('app.sms_only') ? $user->invoices()->where('status', 'unpaid')->get() : collect(),
            'stats' => [
                'today' => $mine()->where('status', 'sent')->where('attempted_at', '>=', today())->count(),
                'month' => $mine()->where('status', 'sent')->where('attempted_at', '>=', now()->startOfMonth())->count(),
                'scheduled' => SmsCampaign::where('user_id', $user->id)->where('status', 'pending')->where('scheduled_at', '>', now())->count(),
            ],
            'campaigns' => SmsCampaign::withProgress()->with('firstMessage')->where('user_id', $user->id)->latest('id')->take(6)->get(),
            'transactions' => SmsTransaction::where('user_id', $user->id)->latest('id')->paginate(15),
        ]);
    }

    // ---------- Sending ----------
    public function compose(Request $request): View
    {
        $user = $request->user();
        $gateway = SmsGateway::default();

        return view('client.sms.compose', [
            'user' => $user,
            'groups' => SmsGroup::where('user_id', $user->id)->withCount('contacts')->orderBy('name')->get(),
            'templates' => SmsTemplate::where('user_id', $user->id)->orderBy('name')->get(),
            'senders' => SmsSenderId::where('user_id', $user->id)->where('status', 'approved')->pluck('sender')
                ->merge(array_diff($gateway?->senderIdsFor($user) ?? [], [$gateway?->default_sender]))->unique(),
            'defaultMasking' => SmsRates::isMasking($gateway?->default_sender),
            'token' => (string) Str::uuid(),
            'maxTyped' => self::MAX_TYPED_NUMBERS,
        ]);
    }

    public function send(Request $request, CampaignBuilder $builder, SmsDispatcher $dispatcher): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'token' => 'required|uuid',
            'name' => 'nullable|string|max:100',
            'type' => 'required|in:transactional,promotional',
            'sender' => 'nullable|string|max:20',
            'numbers' => 'nullable|string|max:600000',
            'file' => 'nullable|file|max:5120|extensions:csv,txt',
            'groups' => 'nullable|array',
            'groups.*' => ['integer', Rule::exists('sms_groups', 'id')->where('user_id', $user->id)],
            'message' => 'required|string|max:2000',
            'scheduled_at' => 'nullable|date|after:now',
        ], ['scheduled_at.after' => 'শিডিউলের সময় এখনকার পরে হতে হবে।', 'file.extensions' => 'শুধু CSV বা TXT ফাইল দিন।']);

        $typed = PhoneNumber::parseList($data['numbers'] ?? '');
        if (count($typed['contacts']) > self::MAX_TYPED_NUMBERS) {
            return back()->withInput()->with('err', 'নম্বরের ঘরে সর্বোচ্চ '.self::MAX_TYPED_NUMBERS.'টি নম্বর দেওয়া যায়। বেশি হলে ফাইল বা কন্টাক্ট গ্রুপ দিন।');
        }
        $file = PhoneNumber::parseList(PhoneNumber::fileText((string) $request->file('file')?->get()));
        $saved = SmsContact::whereIn('group_id', $data['groups'] ?? [])->pluck('name', 'phone')->map(fn ($name) => (string) $name)->all();
        // The box takes numbers only. A name saved in a group wins over one in the file.
        $recipients = array_filter($saved, fn (string $name) => $name !== '') + array_filter($file['contacts'], fn (string $name) => $name !== '') + $saved + $file['contacts'] + array_fill_keys(array_keys($typed['contacts']), '');

        try {
            $campaign = $builder->create($user, [
                'token' => $data['token'],
                'name' => $data['name'] ?? 'SMS '.now()->format('d M, h:i A'),
                'message' => str_replace("\r\n", "\n", $data['message']),
                'type' => $data['type'],
                'sender' => $data['sender'] ?? null,
                'scheduled_at' => isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null,
            ], $recipients);
        } catch (SmsException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        $dispatcher->sendNowIfSmall($campaign);
        $invalid = $typed['invalid'] + $file['invalid'];
        $note = $invalid ? " {$invalid}টি ভুল নম্বর বাদ গেছে।" : '';

        return redirect()->route('client.sms.campaigns.show', $campaign)->with('ok', "{$campaign->total}টি নম্বরের জন্য ".SmsMoney::format($campaign->cost)." কাটা হয়েছে।{$note}");
    }

    // ---------- Reports ----------
    public function campaigns(Request $request): View
    {
        return view('client.sms.campaigns', [
            'campaigns' => SmsCampaign::withProgress()->with('firstMessage')->where('user_id', $request->user()->id)->latest('id')->paginate(25),
        ]);
    }

    public function campaign(Request $request, SmsCampaign $campaign): View
    {
        $this->own($request, $campaign->user_id);

        return view('client.sms.campaign', self::campaignData($request, $campaign));
    }

    /** @return array<string, mixed> */
    public static function campaignData(Request $request, SmsCampaign $campaign): array
    {
        return [
            'campaign' => $campaign->load('user', 'gateway'),
            'counts' => $campaign->messages()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'messages' => $campaign->messages()->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
                ->orderBy('id')->paginate(50)->withQueryString(),
        ];
    }

    public function export(Request $request, SmsCampaign $campaign): StreamedResponse
    {
        $this->own($request, $campaign->user_id);

        return response()->streamDownload(function () use ($campaign) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel show Bangla
            fputcsv($out, ['phone', 'message', 'parts', 'cost', 'status', 'time', 'error'], escape: '');
            foreach ($campaign->messages()->lazyById(1000) as $m) {
                // A leading apostrophe stops a spreadsheet from running text as a formula.
                $body = preg_match('/^[=+\-@\t]/', $m->body) ? "'".$m->body : $m->body;
                fputcsv($out, [$m->phone, $body, $m->parts, SmsMoney::toTaka($m->cost), $m->status, $m->attempted_at?->format('Y-m-d H:i:s'), $m->error], escape: '');
            }
            fclose($out);
        }, "sms-report-{$campaign->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function cancel(Request $request, SmsCampaign $campaign, SmsDispatcher $dispatcher): RedirectResponse
    {
        $this->own($request, $campaign->user_id);
        try {
            $dispatcher->cancel($campaign);
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', 'ক্যাম্পেইন বাতিল হয়েছে। যেগুলো পাঠানো হয়নি সেগুলোর টাকা ফেরত গেছে।');
    }

    // ---------- Templates ----------
    public function templates(Request $request): View
    {
        return view('client.sms.templates', ['templates' => SmsTemplate::where('user_id', $request->user()->id)->orderBy('name')->get()]);
    }

    public function templateSave(Request $request, ?SmsTemplate $template = null): RedirectResponse
    {
        if ($template?->exists) {
            $this->own($request, $template->user_id);
        }
        $data = $request->validate(['name' => 'required|string|max:100', 'body' => 'required|string|max:2000']);
        ($template ?? new SmsTemplate)->fill($data + ['user_id' => $request->user()->id])->save();

        return redirect()->route('client.sms.templates')->with('ok', 'টেমপ্লেট সেভ হয়েছে।');
    }

    public function templateDelete(Request $request, SmsTemplate $template): RedirectResponse
    {
        $this->own($request, $template->user_id);
        $template->delete();

        return back()->with('ok', 'টেমপ্লেট মুছে ফেলা হয়েছে।');
    }

    // ---------- Sender IDs ----------
    public function senders(Request $request): View
    {
        return view('client.sms.senders', ['senders' => SmsSenderId::where('user_id', $request->user()->id)->latest('id')->get()]);
    }

    public function senderRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sender' => ['required', 'string', 'regex:/^(?=.*[A-Za-z])[A-Za-z0-9 .&-]{3,11}$/', Rule::unique('sms_sender_ids')->where('user_id', $request->user()->id)],
            'purpose' => 'required|string|max:500',
        ], ['sender.regex' => 'Sender ID ৩ থেকে ১১ অক্ষরের ইংরেজি নাম হতে হবে।', 'sender.unique' => 'এই Sender ID আগেই আবেদন করা হয়েছে।']);
        SmsSenderId::create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);

        return back()->with('ok', 'আবেদন জমা হয়েছে। অনুমোদন হলে SMS পাঠানোর পেজে দেখা যাবে।');
    }

    // ---------- Balance ----------
    public function topup(Request $request): View
    {
        $user = $request->user()->load('smsParent');
        $packs = $user->hasMenu('order')
            ? Product::where('active', true)->where('type', Product::SMS)->orderBy('sort')->orderBy('id')->get()
                ->filter(fn (Product $product): bool => $product->isSmsPack() && $product->isOpenTo($user))
            : collect();

        return view('client.sms.topup', ['user' => $user, 'packs' => $packs]);
    }

    public function topupOrder(Request $request, Billing $billing, MetaTracking $meta): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->sms_parent_id !== null, 404); // their reseller gives them balance
        $data = $request->validate(['amount' => ['required', 'integer', 'min:'.(int) Setting::get('sms_min_topup'), 'max:1000000']]);

        $invoice = $billing->orderSmsTopup($user, (float) $data['amount']);
        $meta->ordered($request, $invoice, 'Bulk SMS balance');

        return redirect()->route('client.invoices.show', $invoice)->with('ok', 'ইনভয়েস তৈরি হয়েছে। পেমেন্ট হলেই ব্যালান্সে টাকা যোগ হবে।');
    }

    // ---------- API ----------
    public function api(Request $request): View
    {
        return view('client.sms.api', ['user' => $request->user()]);
    }

    public function apiKey(Request $request): RedirectResponse
    {
        $key = 'ds_'.Str::random(40);
        $request->user()->forceFill(['sms_api_key' => $key, 'sms_api_key_hash' => hash('sha256', $key), 'sms_api_key_hint' => substr($key, -4)])->save();

        return back()->with('ok', 'নতুন API key তৈরি হয়েছে।');
    }

    public function apiKeyDelete(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['sms_api_key' => null, 'sms_api_key_hash' => null, 'sms_api_key_hint' => null])->save();

        return back()->with('ok', 'API key বন্ধ করা হয়েছে।');
    }

    private function own(Request $request, int $ownerId): void
    {
        abort_unless($ownerId === $request->user()->id, 404);
    }
}
