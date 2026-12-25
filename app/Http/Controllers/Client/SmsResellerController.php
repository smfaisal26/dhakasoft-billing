<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SmsCampaign;
use App\Models\SmsTransaction;
use App\Models\User;
use App\Services\Sms\SmsCredits;
use App\Services\Sms\SmsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A reseller's own clients: create accounts and hand out credits.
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
        $client = new User($data + ['role' => 'client', 'status' => 'active']);
        $client->forceFill(['sms_parent_id' => $reseller->id])->save();

        return redirect()->route('client.sms.reseller.show', $client)->with('ok', 'ক্লায়েন্টের অ্যাকাউন্ট তৈরি হয়েছে। এবার ক্রেডিট দিন।');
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

    public function transfer(Request $request, User $client, SmsCredits $credits): RedirectResponse
    {
        $this->mine($request, $client);
        $data = $request->validate(['credits' => 'required|integer|min:1|max:100000000', 'direction' => 'required|in:give,take']);
        try {
            $credits->transfer($request->user(), $client, $data['direction'] === 'give' ? (int) $data['credits'] : -(int) $data['credits']);
        } catch (SmsException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', number_format($data['credits']).($data['direction'] === 'give' ? ' ক্রেডিট দেওয়া হয়েছে।' : ' ক্রেডিট ফেরত নেওয়া হয়েছে।'));
    }

    public function toggle(Request $request, User $client): RedirectResponse
    {
        $this->mine($request, $client);
        $client->forceFill(['sms_active' => ! $client->sms_active])->save();

        return back()->with('ok', $client->sms_active ? 'SMS চালু করা হয়েছে।' : 'SMS বন্ধ করা হয়েছে।');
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
