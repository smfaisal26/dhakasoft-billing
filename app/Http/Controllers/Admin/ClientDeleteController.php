<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Service;
use App\Models\SmsCampaign;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Deletes a client with everything that belongs to them, once nothing of theirs is still running.
 */
class ClientDeleteController extends Controller
{
    public function confirm(User $user): View
    {
        abort_if($user->isAdmin(), 404);

        return view('admin.client-delete', [
            'client' => $user->loadCount(['services', 'domains', 'invoices', 'tickets', 'smsClients']),
            'blockers' => $this->blockers($user),
            'received' => (float) $user->payments()->where('status', 'completed')->sum('amount'),
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $deleted = DB::transaction(function () use ($user): bool {
            User::whereKey($user->id)->lockForUpdate()->first();
            if ($this->blockers($user)->isNotEmpty()) {
                return false;
            }

            return (bool) $user->delete(); // the database removes the client's own records with the account
        });

        if (! $deleted) {
            return redirect()->route('admin.clients.delete', $user)->with('err', 'এই ক্লায়েন্টের কিছু জিনিস এখনো চালু আছে, তাই ডিলিট হয়নি।');
        }

        return redirect()->route('admin.clients')->with('ok', "ক্লায়েন্ট {$user->name} ডিলিট হয়েছে।");
    }

    /**
     * What is still running for the client. Deleting these records would leave a hosting account or a domain
     * live with no trace of it in billing, or cut an SMS campaign off halfway.
     *
     * @return Collection<int, array{label: string, status: string, url: string}>
     */
    private function blockers(User $user): Collection
    {
        $services = $user->services()->with('product')
            ->where(fn ($q) => $q->whereIn('status', ['active', 'suspended'])->orWhereNotNull('username'))->get()
            ->map(fn (Service $service): array => ['label' => $service->label(), 'status' => $service->status, 'url' => route('admin.services.show', $service)]);
        $domains = $user->domains()->where('status', 'active')->get()
            ->map(fn (Domain $domain): array => ['label' => $domain->domain, 'status' => $domain->status, 'url' => route('admin.domains.show', $domain)]);
        $campaigns = SmsCampaign::where('user_id', $user->id)->whereIn('status', ['pending', 'sending'])->get()
            ->map(fn (SmsCampaign $campaign): array => ['label' => 'SMS ক্যাম্পেইন #'.$campaign->id, 'status' => $campaign->status, 'url' => route('admin.sms.campaigns.show', $campaign)]);

        return collect([...$services, ...$domains, ...$campaigns]);
    }
}
