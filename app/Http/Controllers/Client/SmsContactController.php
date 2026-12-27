<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SmsBlock;
use App\Models\SmsContact;
use App\Models\SmsGroup;
use App\Models\User;
use App\Services\Sms\CampaignBuilder;
use App\Services\Sms\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsContactController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.sms.groups', [
            'groups' => SmsGroup::where('user_id', $request->user()->id)->withCount('contacts')->latest('id')->get(),
            'blocks' => SmsBlock::where('user_id', $request->user()->id)->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $group = SmsGroup::create($request->validate(['name' => 'required|string|max:100']) + ['user_id' => $request->user()->id]);

        return redirect()->route('client.sms.groups.show', $group)->with('ok', 'গ্রুপ তৈরি হয়েছে। এবার নম্বর যোগ করুন।');
    }

    /** One group with every billing client, so the admin can message their own customers. */
    public function importClients(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $contacts = [];
        foreach (User::where('role', 'client')->where('status', 'active')->whereNull('sms_parent_id')->whereNotNull('phone')->get(['name', 'phone']) as $client) {
            if ($phone = PhoneNumber::normalize($client->phone)) {
                $contacts[$phone] = $client->name;
            }
        }
        $group = SmsGroup::firstOrCreate(['user_id' => $request->user()->id, 'name' => 'সব বিলিং ক্লায়েন্ট']);
        $this->add($group, $contacts);

        return redirect()->route('client.sms.groups.show', $group)->with('ok', count($contacts).'জন ক্লায়েন্ট গ্রুপে আছে।');
    }

    public function show(Request $request, SmsGroup $group): View
    {
        $this->own($request, $group);
        $search = trim((string) $request->query('q'));

        return view('client.sms.group', [
            'group' => $group->loadCount('contacts'),
            'contacts' => $group->contacts()->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function import(Request $request, SmsGroup $group): RedirectResponse
    {
        $this->own($request, $group);
        $data = $request->validate([
            'numbers' => 'nullable|required_without:file|string|max:600000',
            'file' => 'nullable|file|max:5120|extensions:csv,txt',
        ], ['numbers.required_without' => 'নম্বর লিখুন অথবা ফাইল দিন।', 'file.extensions' => 'শুধু CSV বা TXT ফাইল দিন।']);
        $list = PhoneNumber::parseList(($data['numbers'] ?? '')."\n".PhoneNumber::fileText((string) $request->file('file')?->get()));
        if (count($list['contacts']) + $group->contacts()->count() > CampaignBuilder::MAX_RECIPIENTS) {
            return back()->withInput()->with('err', 'এক গ্রুপে সর্বোচ্চ '.number_format(CampaignBuilder::MAX_RECIPIENTS).' নম্বর রাখা যায়।');
        }
        $this->add($group, $list['contacts']);

        return back()->with('ok', count($list['contacts']).'টি নম্বর সেভ হয়েছে।'.($list['invalid'] ? " {$list['invalid']}টি ভুল নম্বর বাদ গেছে।" : ''));
    }

    public function deleteContact(Request $request, SmsGroup $group, SmsContact $contact): RedirectResponse
    {
        $this->own($request, $group);
        abort_unless($contact->group_id === $group->id, 404);
        $contact->delete();

        return back()->with('ok', 'নম্বর মুছে ফেলা হয়েছে।');
    }

    public function delete(Request $request, SmsGroup $group): RedirectResponse
    {
        $this->own($request, $group);
        $group->delete();

        return redirect()->route('client.sms.groups')->with('ok', 'গ্রুপ মুছে ফেলা হয়েছে।');
    }

    public function block(Request $request): RedirectResponse
    {
        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            return back()->with('err', 'সঠিক মোবাইল নম্বর দিন।');
        }
        SmsBlock::firstOrCreate(['user_id' => $request->user()->id, 'phone' => $phone]);

        return back()->with('ok', 'এই নম্বরে আর SMS যাবে না।');
    }

    public function unblock(Request $request, SmsBlock $block): RedirectResponse
    {
        abort_unless($block->user_id === $request->user()->id, 404);
        $block->delete();

        return back()->with('ok', 'ব্লক তুলে নেওয়া হয়েছে।');
    }

    /** @param array<string, string> $contacts phone => name */
    private function add(SmsGroup $group, array $contacts): void
    {
        $now = now();
        foreach (array_chunk($contacts, 500, true) as $chunk) {
            $rows = [];
            foreach ($chunk as $phone => $name) {
                $rows[] = ['group_id' => $group->id, 'phone' => (string) $phone, 'name' => $name !== '' ? $name : null, 'created_at' => $now, 'updated_at' => $now];
            }
            // Re-importing refreshes names, but a bare number never wipes a saved name.
            SmsContact::upsert(array_values(array_filter($rows, fn (array $r) => $r['name'] !== null)), ['group_id', 'phone'], ['name', 'updated_at']);
            SmsContact::insertOrIgnore(array_values(array_filter($rows, fn (array $r) => $r['name'] === null)));
        }
    }

    private function own(Request $request, SmsGroup $group): void
    {
        abort_unless($group->user_id === $request->user()->id, 404);
    }
}
