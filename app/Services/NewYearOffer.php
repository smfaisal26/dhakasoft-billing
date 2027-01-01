<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Models\TldPrice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The New Year bundle: a new .com domain and a year of hosting at one price. The admin sets the price, the last
 * day and the hosting package. Both parts renew at their regular prices.
 */
class NewYearOffer
{
    public const TITLE = 'New Year Offer 2027';

    public const TLD = 'com';

    private function __construct(
        public readonly Product $product,
        public readonly TldPrice $tld,
        public readonly float $price,
        public readonly Carbon $endsAt,
    ) {}

    /** The offer while it can be ordered, else null. */
    public static function current(): ?self
    {
        if (Setting::get('offer_active') !== '1') {
            return null;
        }
        $endsAt = Carbon::parse(Setting::get('offer_ends_on'))->endOfDay();
        $product = self::product();
        $tld = TldPrice::where('tld', self::TLD)->where('active', true)->first();
        if ($endsAt->isPast() || ! $product || ! $tld) {
            return null;
        }
        $offer = new self($product, $tld, (float) Setting::get('offer_price'), $endsAt);

        // After a price cut elsewhere, the bundle must not cost more than its parts.
        return $offer->saving() > 0 ? $offer : null;
    }

    /** @return Collection<int, Product> the packages the offer can include, cheapest first */
    public static function products(): Collection
    {
        return Product::where('active', true)->where('type', Product::HOSTING)->whereNotNull('price_yearly')->orderBy('price_yearly')->orderBy('id')->get();
    }

    /** The package the admin chose, or the cheapest one until a choice is made. */
    public static function product(): ?Product
    {
        $products = self::products();
        $chosen = (string) Setting::get('offer_product_id');

        return $chosen === '' ? $products->first() : $products->find((int) $chosen);
    }

    public function regularPrice(): float
    {
        return round((float) $this->product->price_yearly + (float) $this->tld->register_price, 2);
    }

    public function saving(): float
    {
        return round($this->regularPrice() - $this->price, 2);
    }

    /** What the client pays for both parts each year after the first. */
    public function renewPrice(): float
    {
        return round((float) $this->product->price_yearly + (float) $this->tld->renew_price, 2);
    }

    /** A price without needless decimals, such as ৳2,027. */
    public static function money(float|string $amount): string
    {
        return preg_replace('/\.00$/', '', Billing::money($amount));
    }
}
