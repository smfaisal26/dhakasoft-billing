<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Domain;
use App\Models\TldPrice;
use App\Services\Billing;
use App\Services\Meta\MetaTracking;
use App\Services\Registrars\DomainManager;
use App\Services\WebsiteSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DomainController extends Controller
{
    private const NAME_RULE = '/^(?!-)[a-z0-9-]{1,63}(?<!-)$/';

    private const NS_RULE = ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i'];

    /** Public domain search; checks the typed TLD plus every other active TLD. */
    public function search(Request $request, DomainManager $manager, MetaTracking $meta): View
    {
        $tlds = TldPrice::where('active', true)->orderBy('sort')->orderBy('tld')->get();
        $query = $request->query('q');
        $query = is_string($query) ? strtolower(trim($query)) : '';
        $query = preg_replace('#^(https?://)?(www\.)?#', '', $query);
        $results = [];
        if ($query !== '') {
            $sld = Str::before($query, '.');
            if (preg_match(self::NAME_RULE, $sld)) {
                $typedTld = Str::contains($query, '.') ? Str::after($query, '.') : null;
                $ordered = $tlds->sortBy(fn (TldPrice $t): int => $t->tld === $typedTld ? 0 : 1)->take(8);
                // Extensions sold by hand (such as .com.bd) are not checked at the registrar, which cannot sell them.
                $names = $ordered->filter(fn (TldPrice $t): bool => $t->auto_register)->map(fn (TldPrice $t): string => $sld.'.'.$t->tld)->values()->all();
                $availability = $names ? $manager->check($names) : [];
                foreach ($ordered as $tld) {
                    $name = $sld.'.'.$tld->tld;
                    $results[] = ['domain' => $name, 'price' => $tld, 'available' => $availability[$name] ?? null];
                }
            }
        }

        if ($results) {
            $meta->onPage('Search', ['search_string' => $query, 'content_category' => 'Domain']);
        }

        // Visitors get the page that Google lists, a search result is not one.
        $seo = $query === '' && ! $request->user() ? WebsiteSeo::for('domain') : null;

        return view('domains.search', ['seo' => $seo, 'query' => $query, 'results' => $results, 'tlds' => $tlds, 'checked' => $manager->enabled(), 'hasCoupons' => Coupon::where('active', true)->exists()]);
    }

    public function order(Request $request, Billing $billing, DomainManager $manager, MetaTracking $meta): RedirectResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9-]+(\.[a-z0-9-]+)+$/i'],
            'years' => 'required|integer|min:1|max:10',
        ]);
        $name = strtolower($data['domain']);
        $price = TldPrice::forDomain($name);
        // Only a name directly under an extension can be registered, not www.example.com.
        abort_unless(preg_match(self::NAME_RULE, Str::before($name, '.')) && $price?->tld === Str::after($name, '.'), 422, 'এই ডোমেইন এক্সটেনশন পাওয়া যায় না।');
        $active = Domain::where('domain', $name)->whereIn('status', ['pending', 'active', 'failed'])->exists();
        if ($active) {
            return back()->with('err', 'এই ডোমেইনটা আগেই অর্ডার করা হয়েছে।');
        }
        if ($price->auto_register && ($manager->check([$name])[$name] ?? null) === false) {
            return back()->with('err', "{$name} ডোমেইনটা খালি নেই। অন্য নাম খুঁজুন।");
        }
        $coupon = null;
        if ($request->filled('coupon')) {
            $coupon = Coupon::findUsable($request->input('coupon'), 'domain');
            if (! $coupon) {
                return back()->with('err', 'কুপন কোডটা সঠিক নয় বা মেয়াদ শেষ।');
            }
        }
        $invoice = $billing->orderDomain($request->user(), $name, (int) $data['years'], null, $coupon);
        $meta->ordered($request, $invoice, 'Domain');

        return redirect()->route('client.invoices.show', $invoice)->with('ok', "{$name} অর্ডার হয়েছে। পেমেন্ট হলেই রেজিস্টার হবে।");
    }

    public function index(Request $request): View
    {
        return view('client.domains', ['domains' => $request->user()->domains()->latest()->paginate(20)]);
    }

    public function show(Request $request, Domain $domain, DomainManager $manager): View
    {
        abort_unless($domain->user_id === $request->user()->id, 404);

        return view('client.domain', ['domain' => $domain->load('invoiceItems.invoice'), 'managed' => $manager->enabled() && $domain->registrar, 'defaultNs' => $manager->defaultNameservers()]);
    }

    public function nameservers(Request $request, Domain $domain, DomainManager $manager): RedirectResponse
    {
        abort_unless($domain->user_id === $request->user()->id && $domain->status === 'active', 404);
        $data = $request->validate(['ns' => 'required|array|min:2|max:4', 'ns.*' => self::NS_RULE]);
        $ns = array_values(array_unique(array_filter(array_map(fn ($n) => strtolower(trim((string) $n)), $data['ns']))));
        if (count($ns) < 2) {
            return back()->withErrors(['ns' => 'অন্তত দুটি নেমসার্ভার দিন।']);
        }
        $ok = $manager->setNameservers($domain, $ns);

        return back()->with($ok ? 'ok' : 'err', $ok ? 'নেমসার্ভার আপডেট হয়েছে। ছড়িয়ে পড়তে কয়েক ঘণ্টা লাগতে পারে।' : 'নেমসার্ভার সেভ হয়েছে, অ্যাডমিন রেজিস্ট্রারে আপডেট করবেন।');
    }

    public function epp(Request $request, Domain $domain, DomainManager $manager, Billing $billing): RedirectResponse
    {
        abort_unless($domain->user_id === $request->user()->id && $domain->status === 'active', 404);
        $code = $manager->eppCode($domain);
        if ($code === null) {
            return back()->with('err', 'EPP কোড এখন পাওয়া যাচ্ছে না। সাপোর্ট টিকেট খুলুন।');
        }
        $billing->notify($request->user(), 'EPP code for '.$domain->domain, "EPP / transfer code for {$domain->domain}: {$code}");

        return back()->with('ok', 'EPP কোড আপনার ইমেইলে পাঠানো হয়েছে।');
    }

    public function toggleAutoRenew(Request $request, Domain $domain): RedirectResponse
    {
        abort_unless($domain->user_id === $request->user()->id, 404);
        $domain->update(['auto_renew' => ! $domain->auto_renew]);

        return back()->with('ok', $domain->auto_renew ? 'অটো রিনিউ চালু হয়েছে।' : 'অটো রিনিউ বন্ধ হয়েছে।');
    }
}
