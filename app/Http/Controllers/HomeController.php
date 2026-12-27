<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** @var array<string, array{title: string, type: string}> address => the packages listed on that page */
    public const PAGES = [
        'hosting' => ['title' => 'Hosting প্যাকেজ', 'type' => Product::HOSTING],
        'bulk-sms' => ['title' => 'Bulk SMS প্যাকেজ', 'type' => Product::SMS],
    ];

    public function index(Request $request): View
    {
        $products = $this->products($request->user());
        $sections = collect(self::PAGES)
            ->map(fn (array $page, string $section): array => ['title' => $page['title'], 'url' => route('packages', $section), 'products' => $products->where('type', $page['type'])])
            ->push(['title' => 'অন্যান্য সার্ভিস', 'url' => null, 'products' => $products->whereNotIn('type', array_column(self::PAGES, 'type'))]);

        $sections = $sections->filter(fn (array $section): bool => $section['products']->isNotEmpty());

        // Clients come here from their panel to order. Visitors get the company front page, and so do admins, to see it.
        if ($request->user()?->isAdmin() === false) {
            return view('store', ['sections' => $sections]);
        }

        $tlds = TldPrice::where('active', true)->orderBy('sort')->orderBy('tld')->get();

        return view('front', [
            'front' => true,
            'sections' => $sections,
            'tlds' => $tlds,
            'services' => $this->services($products, $tlds),
            'payments' => array_keys(array_filter(['bKash' => Setting::get('bkash_manual_number'), 'নগদ' => Setting::get('nagad_manual_number'), 'রকেট' => Setting::get('rocket_manual_number')])),
        ]);
    }

    /**
     * The services on the front page, each with its lowest price when there is one.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, TldPrice>  $tlds
     * @return list<array{title: string, text: string, url: string, price: ?string, icon: string}>
     */
    private function services(Collection $products, Collection $tlds): array
    {
        $from = fn (?string $amount, string $unit): ?string => $amount === null ? null : preg_replace('/\.00$/', '', $amount)."/{$unit} থেকে";
        $hosting = $products->where('type', Product::HOSTING)->whereNotNull('price_monthly')->min('price_monthly');
        $domain = $tlds->min('register_price');
        $sms = $products->filter(fn (Product $product): bool => $product->isSmsPack())->sortBy(fn (Product $product): float => (float) $product->sms_rate)->first();

        return [
            ['title' => 'ডোমেইন', 'text' => 'আপনার ব্যবসার নামে ডোমেইন খুঁজুন আর রেজিস্টার করুন।', 'url' => route('domains.search'), 'price' => $from($domain === null ? null : Billing::money($domain), 'বছর'), 'icon' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM3 12h18M12 3c2.5 2.6 3.700 5.600 3.700 9s-1.200 6.400-3.700 9c-2.500-2.600-3.700-5.600-3.700-9S9.500 5.600 12 3Z'],
            ['title' => 'হোস্টিং', 'text' => 'cPanel সহ হোস্টিং, ওয়েবসাইট আর ইমেইল দুটোর জন্যই।', 'url' => route('packages', 'hosting'), 'price' => $from($hosting === null ? null : Billing::money($hosting), 'মাস'), 'icon' => 'M4 4h16v7H4zM4 13h16v7H4zM7.500 7.500h.01M7.500 16.500h.01M12 7.500h5M12 16.500h5'],
            ['title' => 'ওয়েবসাইট', 'text' => 'দোকান, প্রতিষ্ঠান বা নিজের কাজের জন্য ওয়েবসাইট।', 'url' => $products->contains('type', 'website') ? '#packages' : '#contact', 'price' => null, 'icon' => 'M3 5h18v14H3zM3 9h18M6 7h.01M8.500 7h.01M7 12.500h5M7 15.500h3M15 12.500h3v3h-3z'],
            ['title' => 'Bulk SMS', 'text' => 'একসাথে অনেক কাস্টমারকে অফার, নোটিশ বা আপডেট পাঠান।', 'url' => route('packages', 'bulk-sms'), 'price' => $from($sms?->smsRateLabel(), 'SMS'), 'icon' => 'M4 5h16v11H9.500L5.500 19.500V16H4zM8 9h8M8 12h5'],
        ];
    }

    /** One kind of package on a page of its own, with an address that can be shared. */
    public function packages(Request $request, string $section): View
    {
        $page = self::PAGES[$section];

        return view('packages', ['title' => $page['title'], 'products' => $this->products($request->user())->where('type', $page['type'])]);
    }

    /** @return Collection<int, Product> */
    private function products(?User $user): Collection
    {
        return Product::where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Product $product): bool => $product->isOpenTo($user));
    }
}
