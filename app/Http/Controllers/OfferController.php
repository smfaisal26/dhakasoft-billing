<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Service;
use App\Services\Billing;
use App\Services\NewYearOffer;
use App\Services\Registrars\DomainManager;
use App\Services\WebsiteSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The New Year offer: its page on the website, and the order of a .com domain with hosting. */
class OfferController extends Controller
{
    public function show(): View
    {
        $offer = NewYearOffer::current();

        return view('offer', ['front' => true, 'logoOnly' => true, 'offer' => $offer, 'seo' => $offer ? WebsiteSeo::forOffer($offer) : null]);
    }

    /** Checks the name the visitor typed and shows what they will pay. */
    public function order(Request $request, DomainManager $manager): View|RedirectResponse
    {
        $offer = NewYearOffer::current();
        if (! $offer) {
            return redirect()->route('offer');
        }
        $typed = is_string($request->query('domain')) ? trim($request->query('domain')) : '';
        $domain = $this->domainName($typed);

        return view('offer-order', [
            'offer' => $offer,
            'typed' => $typed,
            'domain' => $domain,
            'problem' => $domain ? $this->problem($domain, $manager) : ($typed === '' ? null : 'invalid'),
            'checked' => $manager->enabled(),
        ]);
    }

    public function store(Request $request, Billing $billing, DomainManager $manager): RedirectResponse
    {
        $offer = NewYearOffer::current();
        if (! $offer) {
            return redirect()->route('offer');
        }
        $typed = $request->validate(['domain' => 'required|string|max:190'])['domain'];
        $domain = $this->domainName($typed);
        if (! $domain || $this->problem($domain, $manager)) {
            // The order page names the problem.
            return redirect()->route('offer.order', ['domain' => $typed]);
        }
        $invoice = $billing->orderOffer($request->user(), $offer, $domain);

        return redirect()->route('client.invoices.show', $invoice)->with('ok', "{$domain} ও হোস্টিং অর্ডার হয়েছে। পেমেন্ট হলেই চালু হবে।");
    }

    /** "https://www.MyShop.com/" and "myshop" both mean myshop.com. Names under another extension are not in the offer. */
    private function domainName(string $typed): ?string
    {
        $name = preg_replace('#^(https?://)?(www\.)?|[/?\#].*$#', '', strtolower(trim($typed)));
        $name = Str::chopEnd($name, '.'.NewYearOffer::TLD);

        return preg_match('/^(?!-)[a-z0-9-]{1,63}(?<!-)$/D', $name) ? $name.'.'.NewYearOffer::TLD : null;
    }

    /** Why the domain cannot be ordered: "ordered" here already, "taken" elsewhere, or null when it can. */
    private function problem(string $domain, DomainManager $manager): ?string
    {
        $ordered = Domain::where('domain', $domain)->whereIn('status', ['pending', 'active', 'failed'])->exists()
            || Service::where('domain', $domain)->whereIn('status', ['pending', 'active', 'suspended'])->exists();
        if ($ordered) {
            return 'ordered';
        }

        return ($manager->check([$domain])[$domain] ?? null) === false ? 'taken' : null;
    }
}
