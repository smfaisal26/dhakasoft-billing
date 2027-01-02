<?php

namespace App\Services;

use App\Http\Controllers\HomeController;
use App\Models\Post;
use App\Models\Setting;

/**
 * What search engines read on the pages of the public website. Its keys are those of WebsiteContent::PAGES.
 */
class WebsiteSeo
{
    /**
     * The one address of a page that search engines should list. The website and billing domains can show the same page.
     */
    public static function url(string $page = 'home'): string
    {
        [$route, $parameters] = match (true) {
            $page === 'home', $page === 'bulk-sms' && config('app.sms_only') => ['home', []],
            $page === 'domain' => ['domains.search', []],
            isset(HomeController::PAGES[$page]) => ['packages', ['section' => $page]],
            default => ['services.show', ['service' => $page]],
        };

        return self::base().route($route, $parameters, absolute: false);
    }

    /** @return array{description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function for(string $page): array
    {
        return [
            'description' => WebsiteContent::PAGES[$page]['description'],
            'url' => self::url($page),
            'image' => self::base().($page === 'home' ? '/images/share.jpg' : "/images/services/{$page}.jpg"),
            'schema' => ['@context' => 'https://schema.org', '@graph' => $page === 'home' ? self::companySchema() : self::serviceSchema($page)],
        ];
    }

    public static function blogUrl(int $page = 1): string
    {
        return self::base().route('blog', $page > 1 ? ['page' => $page] : [], absolute: false);
    }

    public static function postUrl(Post $post): string
    {
        return self::base().route('blog.show', $post, absolute: false);
    }

    /** @return array{description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function forBlog(int $page): array
    {
        return [
            'description' => 'Simple guides on websites, domains, hosting, bulk SMS and online marketing for businesses in Bangladesh.',
            'url' => self::blogUrl($page),
            'image' => self::base().'/images/share.jpg',
            'schema' => ['@context' => 'https://schema.org', '@graph' => [self::breadcrumbs(['Blog' => self::blogUrl()])]],
        ];
    }

    /** @return array{type: string, description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function forPost(Post $post): array
    {
        $url = self::postUrl($post);
        $image = self::base().'/images/'.$post->picture;
        $company = ['@type' => 'Organization', '@id' => self::url().'#company', 'name' => Setting::get('company_name'), 'url' => self::url()];

        return [
            'type' => 'article',
            'description' => $post->description,
            'url' => $url,
            'image' => $image,
            'schema' => ['@context' => 'https://schema.org', '@graph' => [
                [
                    '@type' => 'BlogPosting',
                    'headline' => $post->title,
                    'description' => $post->description,
                    'image' => $image,
                    'url' => $url,
                    'mainEntityOfPage' => $url,
                    'datePublished' => $post->published_at->toAtomString(),
                    'dateModified' => $post->published_at->max($post->updated_at)->toAtomString(),
                    'author' => $company,
                    'publisher' => $company,
                ],
                self::breadcrumbs(['Blog' => self::blogUrl(), $post->title => $url]),
            ]],
        ];
    }

    public static function offerUrl(): string
    {
        return self::base().route('offer', absolute: false);
    }

    /** @return array{description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function forOffer(NewYearOffer $offer): array
    {
        $description = 'A new .com domain and 1 year of '.$offer->product->name.' for '.NewYearOffer::money($offer->price).'. Order by '.$offer->endsAt->format('j F Y').'.';

        return [
            'description' => $description,
            'url' => self::offerUrl(),
            'image' => self::base().'/images/share.jpg',
            'schema' => ['@context' => 'https://schema.org', '@graph' => [self::breadcrumbs([NewYearOffer::TITLE => self::offerUrl()])]],
        ];
    }

    /** The page of one free tool, or the list of them. */
    public static function freeUrl(?string $tool = null): string
    {
        return self::base().($tool ? route('free.show', $tool, absolute: false) : route('free', absolute: false));
    }

    /** @return array{description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function forFree(): array
    {
        return [
            'description' => FreeContent::DESCRIPTION,
            'url' => self::freeUrl(),
            'image' => self::base().'/images/share.jpg',
            'schema' => ['@context' => 'https://schema.org', '@graph' => [self::breadcrumbs([FreeContent::TITLE => self::freeUrl()])]],
        ];
    }

    /** @return array{description: string, url: string, image: string, schema: array<string, mixed>} */
    public static function forFreeTool(string $tool): array
    {
        ['name' => $name, 'description' => $description] = FreeContent::TOOLS[$tool];

        return [
            'description' => $description,
            'url' => self::freeUrl($tool),
            'image' => self::base().'/images/share.jpg',
            'schema' => ['@context' => 'https://schema.org', '@graph' => [
                [
                    '@type' => 'WebApplication',
                    'name' => $name,
                    'description' => $description,
                    'url' => self::freeUrl($tool),
                    'applicationCategory' => 'UtilitiesApplication',
                    'operatingSystem' => 'Any',
                    'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'BDT'],
                ],
                self::breadcrumbs([FreeContent::TITLE => self::freeUrl(), $name => self::freeUrl($tool)]),
            ]],
        ];
    }

    /**
     * @param  array<string, string>  $pages  name => address, below the front page
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $pages): array
    {
        $items = [];
        foreach (['Home' => self::url(), ...$pages] as $name => $url) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $name, 'item' => $url];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    private static function base(): string
    {
        return rtrim(config('app.website_url') ?: config('app.url'), '/');
    }

    /** @return list<array<string, mixed>> */
    private static function companySchema(): array
    {
        $home = self::url();
        $address = Setting::get('company_address');

        return [
            array_filter([
                '@type' => 'ProfessionalService',
                '@id' => $home.'#company',
                'name' => Setting::get('company_name'),
                'url' => $home,
                'logo' => self::base().'/images/logo.png',
                'image' => self::base().'/images/share.jpg',
                'description' => WebsiteContent::PAGES['home']['description'],
                'telephone' => Setting::get('company_phone'),
                'email' => Setting::get('support_email'),
                'address' => $address ? ['@type' => 'PostalAddress', 'streetAddress' => trim(preg_replace('/\s+/', ' ', $address)), 'addressCountry' => 'BD'] : null,
                'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
            ]),
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => Setting::get('company_name'),
                'url' => $home,
                'publisher' => ['@id' => $home.'#company'],
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function serviceSchema(string $page): array
    {
        $title = HomeController::SERVICES[$page]['title'];

        return [
            [
                '@type' => 'Service',
                'name' => $title,
                'description' => WebsiteContent::PAGES[$page]['description'],
                'url' => self::url($page),
                'provider' => ['@type' => 'ProfessionalService', '@id' => self::url().'#company', 'name' => Setting::get('company_name'), 'url' => self::url()],
                'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
            ],
            self::breadcrumbs([$title => self::url($page)]),
        ];
    }
}
