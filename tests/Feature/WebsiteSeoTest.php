<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\Setting;
use App\Models\User;
use App\Services\FreeContent;
use App\Services\WebsiteContent;
use App\Services\WebsiteSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['app.url' => 'https://billing.example.com', 'app.website_url' => 'https://example.com']);
    }

    public function test_sitemap_lists_every_page_and_each_describes_itself(): void
    {
        $this->assertEqualsCanonicalizing(['home', ...array_keys(HomeController::SERVICES)], array_keys(WebsiteContent::PAGES));
        $sitemap = simplexml_load_string($this->get('https://example.com/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent());
        $this->assertCount(count(WebsiteContent::PAGES) + 1 + count(FreeContent::TOOLS), $sitemap->url);

        $titles = [];
        foreach ($sitemap->url as $entry) {
            $url = (string) $entry->loc;
            $html = $this->get($url)->assertOk()
                ->assertSee('<link rel="canonical" href="'.$url.'">', false)
                ->assertSee('<meta name="description"', false)
                ->assertDontSee('noindex')->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $url);
            $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $schema), $url);
            $this->assertNotNull(json_decode($schema[1]), $url);
            preg_match('#<title>(.+?)</title>#', $html, $title);
            $titles[] = $title[1];
        }
        $this->assertSame($titles, array_unique($titles));
    }

    public function test_the_same_page_on_the_billing_domain_points_to_the_website(): void
    {
        foreach (['hosting', 'domain', 'seo'] as $page) {
            $url = WebsiteSeo::url($page);
            $this->get(str_replace('https://example.com', 'https://billing.example.com', $url))->assertOk()->assertSee('<link rel="canonical" href="'.$url.'">', false);
        }
    }

    public function test_login_search_results_and_panels_stay_out_of_google(): void
    {
        $billing = 'https://billing.example.com';
        foreach (['/login', '/register', '/domains?q=-'] as $path) {
            $this->get($billing.$path)->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        }
        $client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'password' => 'password123']);
        foreach (['/client', '/hosting', '/domains'] as $path) {
            $this->actingAs($client)->get($billing.$path)->assertOk()->assertSee('<meta name="robots" content="noindex">', false)->assertDontSee('Common Questions');
        }
    }

    public function test_company_details_come_from_the_settings(): void
    {
        Setting::put(['company_name' => 'Test </script> Co', 'company_phone' => '01700000000', 'support_email' => '']);

        $html = $this->get('https://example.com')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $schema);
        $company = json_decode($schema[1], true)['@graph'][0];

        $this->assertSame('Test </script> Co', $company['name']);
        $this->assertSame('01700000000', $company['telephone']);
        $this->assertArrayNotHasKey('email', $company);
    }

    public function test_pages_load_their_styles_fonts_and_pictures_from_this_site(): void
    {
        foreach (['/', '/services/seo', '/hosting'] as $path) {
            $html = $this->get('https://example.com'.$path)->assertOk()->getContent();
            preg_match_all('#<(?:script|link rel="(?:stylesheet|preload|preconnect)")[^>]*(?:src|href)="([^"]+)"#', $html, $files);
            preg_match_all('#(https://example\.com/images/services/[^\s">]+)#', $html, $pictures);
            $this->assertNotEmpty($files[1]);
            $this->assertStringContainsString('url(https://example.com/assets/fonts/hind-siliguri-latin-400.woff2)', $html);
            $this->assertStringNotContainsString('rel="stylesheet"', $html);
            foreach ([...$files[1], ...$pictures[1]] as $url) {
                $this->assertStringStartsWith('https://example.com/', $url);
                $this->assertFileExists(public_path(trim(parse_url($url, PHP_URL_PATH), '/')));
            }
        }
    }

    public function test_only_the_pages_of_the_website_are_fetched_ahead(): void
    {
        $rules = '<script type="speculationrules">';
        $this->get('https://example.com/services/seo')->assertOk()->assertSee($rules, false);
        $this->get('https://billing.example.com/login')->assertOk()->assertDontSee($rules, false);
        $client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'password' => 'password123']);
        $this->actingAs($client)->get('https://billing.example.com/client')->assertOk()->assertDontSee($rules, false)->assertSee('rel="stylesheet"', false);
    }
}
