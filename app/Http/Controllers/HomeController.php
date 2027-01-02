<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\FreeContent;
use App\Services\Meta\MetaTracking;
use App\Services\NewYearOffer;
use App\Services\WebsiteContent;
use App\Services\WebsiteSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
     * @var array<string, array{title: string, text: string, route?: array{0: string, 1?: string}, type?: string, points?: list<string>}>
     */
    public const SERVICES = [
        'website-development' => ['title' => 'Website Development', 'text' => 'Websites for businesses, shops and organisations.', 'type' => 'website', 'points' => ['Company and organisation websites', 'Online shops (e-commerce)', 'Designs that fit both mobile and desktop', 'Launch with domain and hosting included']],
        'software-development' => ['title' => 'Software Development', 'text' => 'Software built around the way you work.', 'points' => ['Billing and invoice software', 'Accounts, stock and sales software', 'Customer and staff management', 'Custom features to match your needs']],
        'app-development' => ['title' => 'Apps Development', 'text' => 'Mobile apps for your business or service.', 'points' => ['Mobile apps for businesses and shops', 'Ordering and booking apps', 'Apps connected to your website or software', 'Clean, easy-to-use design']],
        'domain' => ['title' => 'Domain', 'text' => 'Find and register a domain in your business name.', 'route' => ['domains.search']],
        'hosting' => ['title' => 'Hosting', 'text' => 'cPanel hosting for your website and email.', 'route' => ['packages', 'hosting']],
        'bulk-sms' => ['title' => 'Bulk SMS', 'text' => 'Send offers and notices to many customers at once.', 'route' => ['packages', 'bulk-sms']],
        'digital-marketing' => ['title' => 'Digital Marketing', 'text' => 'Reach the right customers online.', 'points' => ['Facebook and Instagram ads', 'Google ads', 'Page and post management', 'Campaign results and reports']],
        'graphics-video-editing' => ['title' => 'Graphics / Video Editing', 'text' => 'Posts, banners, logos and promotional videos.', 'points' => ['Logo and brand design', 'Social media posts and banners', 'Product and promotional videos', 'Reels and short video editing']],
        'seo' => ['title' => 'SEO', 'text' => 'Help your website get found on Google.', 'points' => ['Keyword research', 'Page and content optimisation', 'Speed and technical fixes', 'Local search and Google Maps']],
    ];

    /** @return list<string> the mobile payments that have a number in the settings */
    public static function paymentMethods(): array
    {
        return array_keys(array_filter(['bKash' => Setting::get('bkash_manual_number'), 'Nagad' => Setting::get('nagad_manual_number'), 'Rocket' => Setting::get('rocket_manual_number')]));
    }

    /** @return list<string> the services that are described on a page of their own */
    public static function servicePages(): array
    {
        return array_keys(array_filter(self::SERVICES, fn (array $service): bool => isset($service['points'])));
    }

    public function index(Request $request): View
    {
        if (config('app.sms_only')) {
            return $this->smsHome($request);
        }

        $products = $this->products($request->user());
        $sections = collect(self::PAGES)
            ->map(fn (array $page, string $section): array => ['title' => $page['title'], 'url' => route('packages', $section), 'products' => $products->where('type', $page['type'])])
            ->push(['title' => 'অন্যান্য সার্ভিস', 'url' => null, 'products' => $products->whereNotIn('type', array_column(self::PAGES, 'type'))]);

        $sections = $sections->filter(fn (array $section): bool => $section['products']->isNotEmpty());

        // Clients come here from their panel to order. Visitors get the company front page, and so do admins, to see it.
        if ($request->user()?->isAdmin() === false) {
            return view('store', ['sections' => $sections, 'offer' => NewYearOffer::current()]);
        }

        return view('front', [
            'front' => true,
            'seo' => WebsiteSeo::for('home'),
            'offer' => NewYearOffer::current(),
            'services' => self::SERVICES,
            'tlds' => TldPrice::where('active', true)->orderBy('sort')->orderBy('tld')->get(),
            'payments' => self::paymentMethods(),
            'clientLogos' => array_map('basename', glob(public_path('images/clients/*.{png,jpg,jpeg,webp,svg}'), GLOB_BRACE) ?: []),
        ]);
    }

    /** The home page of the separate bulk SMS site: packages for clients, and what the service does for visitors. */
    private function smsHome(Request $request): View
    {
        $products = $this->products($request->user())->where('type', Product::SMS);
        if ($request->user()?->isAdmin() === false) {
            return view('packages', ['section' => 'bulk-sms', 'offer' => null, 'title' => self::PAGES['bulk-sms']['title'], 'heading' => self::PAGES['bulk-sms']['title'], 'seo' => null, 'products' => $products]);
        }

        return view('sms-front', ['front' => true, 'seo' => WebsiteSeo::for('bulk-sms'), 'products' => $products, 'payments' => self::paymentMethods()]);
    }

    /** What a service without packages of its own covers, and how to ask for it. */
    public function service(Request $request, string $service, MetaTracking $meta): View
    {
        $details = self::SERVICES[$service];
        $meta->onPage('ViewContent', $meta::content($details['title']));

        return view('service', [
            'front' => true,
            'seo' => WebsiteSeo::for($service),
            'slug' => $service,
            'service' => $details,
            'products' => isset($details['type']) ? $this->products($request->user())->where('type', $details['type']) : collect(),
        ]);
    }

    /** One kind of package on a page of its own, with an address that can be shared. */
    public function packages(Request $request, string $section, MetaTracking $meta): View
    {
        $meta->onPage('ViewContent', $meta::content(self::SERVICES[$section]['title']));
        $page = self::PAGES[$section];
        $guest = ! $request->user();

        return view('packages', [
            'section' => $section,
            'offer' => $section === 'hosting' ? NewYearOffer::current() : null,
            'title' => $guest ? WebsiteContent::PAGES[$section]['title'] : $page['title'],
            'heading' => $guest ? WebsiteContent::PAGES[$section]['h1'] : $page['title'],
            'seo' => $guest ? WebsiteSeo::for($section) : null,
            'products' => $this->products($request->user())->where('type', $page['type']),
        ]);
    }

    /** The pages of the public website, for search engines. */
    public function sitemap(): Response
    {
        if (config('app.sms_only')) {
            return $this->sitemapOf([['loc' => WebsiteSeo::url()]]);
        }
        $pages = array_diff(array_keys(WebsiteContent::PAGES), config('app.sms_url') ? ['bulk-sms'] : []);
        $urls = array_values(array_map(fn (string $page): array => ['loc' => WebsiteSeo::url($page)], $pages));
        foreach ([null, ...array_keys(FreeContent::TOOLS)] as $tool) {
            $urls[] = ['loc' => WebsiteSeo::freeUrl($tool)];
        }
        if (NewYearOffer::current()) {
            $urls[] = ['loc' => WebsiteSeo::offerUrl()];
        }
        $posts = Post::published()->latest('published_at')->get(['slug', 'published_at', 'updated_at']);
        if ($posts->isNotEmpty()) {
            $urls[] = ['loc' => WebsiteSeo::blogUrl()];
        }
        foreach ($posts as $post) {
            $urls[] = ['loc' => WebsiteSeo::postUrl($post), 'lastmod' => $post->published_at->max($post->updated_at)->toAtomString()];
        }

        return $this->sitemapOf($urls);
    }

    /** @param  list<array{loc: string, lastmod?: string}>  $urls */
    private function sitemapOf(array $urls): Response
    {
        // The XML line is not in the view: a server with PHP's short_open_tag on reads it there as PHP code.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".view('sitemap', ['urls' => $urls])->render())
            ->header('Content-Type', 'application/xml');
    }

    /** @return Collection<int, Product> */
    private function products(?User $user): Collection
    {
        return Product::where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Product $product): bool => $product->isOpenTo($user));
    }
}
