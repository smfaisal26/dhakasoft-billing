<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SmsCampaign;
use App\Models\SmsTransaction;
use App\Models\User;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsMoney;
use App\Services\Sms\SmsRates;
use App\Services\Sms\SmsWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A reseller's own clients: create accounts, set their rates and give them balance.
 */
class SmsResellerController extends Controller
{
    public function index(Request $request): View
    {
        $reseller = $this->reseller($request);

        return view('client.sms.reseller', [
            'user' => $reseller,
            'clients' => $reseller->smsClients()->latest('id')->paginate(25),
            'held' => $reseller->smsClients()->sum('sms_balance'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $reseller = $this->reseller($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:150',
            'password' => 'required|string|min:8',
        ]);
        $rates = $this->rates($request, $reseller);
        $client = new User($data + ['role' => 'client', 'status' => 'active']);
        $client->forceFill($rates + ['sms_parent_id' => $reseller->id])->save();

        return redirect()->route('client.sms.reseller.show', $client)->with('ok', 'ক্লায়েন্টের অ্যাকাউন্ট তৈরি হয়েছে। এবার ব্যালান্স দিন।');
    }

    public function show(Request $request, User $client): View
    {
        $this->mine($request, $client);

        return view('client.sms.reseller-client', [
            'user' => $request->user(),
            'client' => $client,
            'campaigns' => SmsCampaign::withProgress()->where('user_id', $client->id)->latest('id')->take(10)->get(),
            'transactions' => SmsTransaction::where('user_id', $client->id)->latest('id')->paginate(15),
        ]);
    }

    public function transfer(Request $request, User $client, SmsWallet $wallet): RedirectResponse
    {
        $this->mine($request, $client);
        $data = $request->validate(['amount' => 'required|numeric|decimal:0,2|between:0.01,10000000', 'direction' => 'required|in:give,take']);
        $amount = SmsMoney::toUnits($data['amount']);
        try {
            $wallet->transfer($request->user(), $client, $data['direction'] === 'give' ? $amount : -$amount);
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', SmsMoney::format($amount).($data['direction'] === 'give' ? ' দেওয়া হয়েছে।' : ' ফেরত নেওয়া হয়েছে।'));
    }

    public function updateRates(Request $request, User $client): RedirectResponse
    {
        $this->mine($request, $client);
        $client->forceFill($this->rates($request, $request->user()))->save();

        return back()->with('ok', 'রেট সেভ হয়েছে।');
    }

    public function toggle(Request $request, User $client): RedirectResponse
    {
        $this->mine($request, $client);
        $client->forceFill(['sms_active' => ! $client->sms_active])->save();

        return back()->with('ok', $client->sms_active ? 'SMS চালু করা হয়েছে।' : 'SMS বন্ধ করা হয়েছে।');
    }

    /**
     * The client's rates, never below what the reseller pays.
     *
     * @return array{sms_rate: int, sms_masking_rate: ?int}
     */
    private function rates(Request $request, User $reseller): array
    {
        $min = fn (bool $masking) => 'min:'.SmsMoney::toTaka(SmsRates::perPart($reseller, $masking) ?? 0);
        $data = $request->validate([
            'sms_rate' => ['required', 'numeric', 'decimal:0,4', $min(false), 'max:1000'],
            'sms_masking_rate' => ['nullable', 'numeric', 'decimal:0,4', $min(true), 'max:1000'],
        ], ['min' => 'রেট আপনার নিজের রেট :min টাকার কম হতে পারবে না।']);

        return [
            'sms_rate' => SmsMoney::toUnits($data['sms_rate']),
            'sms_masking_rate' => isset($data['sms_masking_rate']) ? SmsMoney::toUnits($data['sms_masking_rate']) : null,
        ];
    }

    private function reseller(Request $request): User
    {
        abort_unless($request->user()->isSmsReseller(), 404);

        return $request->user();
    }

    private function mine(Request $request, User $client): void
    {
        abort_unless($client->sms_parent_id !== null && $client->sms_parent_id === $this->reseller($request)->id, 404);
    }
}
