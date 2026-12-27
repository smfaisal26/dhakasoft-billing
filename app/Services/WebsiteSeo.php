<?php

namespace App\Services;

use App\Http\Controllers\HomeController;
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
            $page === 'home' => ['home', []],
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
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => self::url()],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => self::url($page)],
                ],
            ],
        ];
    }
}
