<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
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

    /**
     * The services on the front page. Those with a "route" have a page of packages already, the others get one from "points".
     *
     * @var array<string, array{title: string, text: string, art: string, route?: array{0: string, 1?: string}, type?: string, points?: list<string>}>
     */
    public const SERVICES = [
        'website-development' => ['title' => 'Website Development', 'text' => 'ব্যবসা, দোকান বা প্রতিষ্ঠানের জন্য ওয়েবসাইট তৈরি।', 'art' => 'website', 'type' => 'website', 'points' => ['কোম্পানি ও প্রতিষ্ঠানের ওয়েবসাইট', 'অনলাইন দোকান (ই-কমার্স)', 'মোবাইল ও কম্পিউটার দুটোতেই মানানসই ডিজাইন', 'ডোমেইন ও হোস্টিং সহ চালু করা']],
        'software-development' => ['title' => 'Software Development', 'text' => 'আপনার কাজের নিয়ম অনুযায়ী সফটওয়্যার তৈরি।', 'art' => 'software', 'points' => ['বিলিং ও ইনভয়েস সফটওয়্যার', 'হিসাব, স্টক ও বিক্রির সফটওয়্যার', 'কাস্টমার ও কর্মী ব্যবস্থাপনা', 'আপনার চাহিদা অনুযায়ী কাস্টম ফিচার']],
        'app-development' => ['title' => 'Apps Development', 'text' => 'আপনার ব্যবসা বা সেবার জন্য মোবাইল অ্যাপ।', 'art' => 'apps', 'points' => ['ব্যবসা ও দোকানের মোবাইল অ্যাপ', 'অর্ডার ও বুকিং অ্যাপ', 'ওয়েবসাইট বা সফটওয়্যারের সাথে যুক্ত অ্যাপ', 'সহজ ও পরিষ্কার ডিজাইন']],
        'domain' => ['title' => 'Domain', 'text' => 'আপনার ব্যবসার নামে ডোমেইন খুঁজুন ও রেজিস্টার করুন।', 'art' => 'domain', 'route' => ['domains.search']],
        'hosting' => ['title' => 'Hosting', 'text' => 'ওয়েবসাইট আর ইমেইলের জন্য cPanel হোস্টিং।', 'art' => 'hosting', 'route' => ['packages', 'hosting']],
        'bulk-sms' => ['title' => 'Bulk SMS', 'text' => 'একসাথে অনেক কাস্টমারকে অফার বা নোটিশ পাঠান।', 'art' => 'sms', 'route' => ['packages', 'bulk-sms']],
        'digital-marketing' => ['title' => 'Digital Marketing', 'text' => 'অনলাইনে সঠিক কাস্টমারের কাছে আপনার পণ্য পৌঁছান।', 'art' => 'marketing', 'points' => ['Facebook ও Instagram বিজ্ঞাপন', 'Google বিজ্ঞাপন', 'পেজ ও পোস্ট ব্যবস্থাপনা', 'প্রচারের ফলাফল ও রিপোর্ট']],
        'graphics-video-editing' => ['title' => 'Graphics / Video Editing', 'text' => 'পোস্ট, ব্যানার, লোগো আর প্রচারের ভিডিও।', 'art' => 'graphics', 'points' => ['লোগো ও ব্র্যান্ড ডিজাইন', 'সোশ্যাল মিডিয়া পোস্ট ও ব্যানার', 'প্রোডাক্ট ও প্রচারের ভিডিও', 'রিলস ও শর্ট ভিডিও এডিটিং']],
        'seo' => ['title' => 'SEO', 'text' => 'Google সার্চে আপনার ওয়েবসাইট সামনে আনার কাজ।', 'art' => 'seo', 'points' => ['কীওয়ার্ড বাছাই', 'ওয়েবসাইটের লেখা ও পেজ ঠিক করা', 'গতি ও টেকনিক্যাল সমস্যা ঠিক করা', 'স্থানীয় সার্চ ও Google ম্যাপ']],
    ];

    /** @return list<string> the services that are described on a page of their own */
    public static function servicePages(): array
    {
        return array_keys(array_filter(self::SERVICES, fn (array $service): bool => isset($service['points'])));
    }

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

        return view('front', [
            'front' => true,
            'services' => self::SERVICES,
            'tlds' => TldPrice::where('active', true)->orderBy('sort')->orderBy('tld')->get(),
            'payments' => array_keys(array_filter(['bKash' => Setting::get('bkash_manual_number'), 'নগদ' => Setting::get('nagad_manual_number'), 'রকেট' => Setting::get('rocket_manual_number')])),
            'clientLogos' => array_map('basename', glob(public_path('images/clients/*.{png,jpg,jpeg,webp,svg}'), GLOB_BRACE) ?: []),
        ]);
    }

    /** What a service without packages of its own covers, and how to ask for it. */
    public function service(Request $request, string $service): View
    {
        $details = self::SERVICES[$service];

        return view('service', [
            'front' => true,
            'service' => $details,
            'products' => isset($details['type']) ? $this->products($request->user())->where('type', $details['type']) : collect(),
        ]);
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
