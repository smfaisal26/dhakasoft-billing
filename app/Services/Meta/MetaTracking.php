<?php

namespace App\Services\Meta;

use App\Http\Controllers\Admin\ClientLoginController;
use App\Models\Invoice;
use App\Models\MetaEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\Sms\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Facebook Pixel events. Each one goes out twice with the same id: from the browser, and from the server through the
 * Conversions API, which ad blockers do not stop. Meta counts the pair once.
 *
 * Tracking must never break a page or a payment, so every write here is wrapped in rescue().
 */
class MetaTracking
{
    /** Request attribute with the events of the page that is being built. */
    private const PAGE_KEY = 'meta_page_events';

    /** Events of a request that ended in a redirect, for the browser to send from the next page. */
    private const SESSION_KEY = 'meta_browser_events';

    private const COOKIE_RULE = '/^fb\.\d\.\d{10,16}\.[\w.-]{1,500}$/D';

    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|facebookcatalog|meta-external|lighthouse|headless|curl|wget|python|okhttp|monitor/i';

    public static function pixelId(): string
    {
        return (string) Setting::get('meta_pixel_id');
    }

    public static function accessToken(): ?string
    {
        $saved = (string) Setting::get('meta_access_token');

        return $saved === '' ? null : rescue(fn (): string => Crypt::decryptString($saved));
    }

    public static function serverEnabled(): bool
    {
        return self::pixelId() !== '' && self::accessToken() !== null;
    }

    /** Admins are left out, also while they look around in a client's panel. */
    public function tracks(Request $request): bool
    {
        return self::pixelId() !== ''
            && ! $request->user()?->isAdmin()
            && ! ($request->hasSession() && $request->session()->has(ClientLoginController::SESSION_KEY));
    }

    /**
     * Adds an event to the page that is being built. It only counts once the page is really shown.
     *
     * @param  array<string, mixed>  $data
     */
    public function onPage(string $name, array $data = []): void
    {
        $events = request()->attributes->get(self::PAGE_KEY, []);
        request()->attributes->set(self::PAGE_KEY, [...$events, ['name' => $name, 'id' => (string) Str::uuid(), 'data' => $data]]);
    }

    /** Stores the page's events for the server to send, once the page has been built. */
    public function pageShown(Request $request): void
    {
        foreach ($request->attributes->get(self::PAGE_KEY, []) as $event) {
            $this->store($event['name'], $event['id'], $event['data'], $this->visitor($request), $request->fullUrl());
        }
    }

    /**
     * Records something the visitor did in a request that ends in a redirect.
     *
     * @param  array<string, mixed>  $data
     */
    public function action(Request $request, string $name, array $data = [], ?string $id = null): void
    {
        if (! $this->tracks($request)) {
            return;
        }
        $id ??= (string) Str::uuid();
        $request->session()->push(self::SESSION_KEY, ['name' => $name, 'id' => $id, 'data' => $data]);
        $this->store($name, $id, $data, $this->visitor($request), $request->headers->get('referer') ?: $request->fullUrl());
    }

    /** An order placed online. Remembers the visitor, so that the payment can be credited to the right ad. */
    public function ordered(Request $request, Invoice $invoice, string $what): void
    {
        if (! $this->tracks($request) || $invoice->status !== 'unpaid') {
            return;
        }
        if (self::serverEnabled()) {
            rescue(fn () => $invoice->forceFill(['meta_visitor' => ['user' => $this->visitor($request), 'content' => $what]])->save());
        }
        $this->action($request, 'InitiateCheckout', self::content($what, (float) $invoice->total), 'order-'.$invoice->id);
    }

    /**
     * Money received for an order that was placed online. Renewals and invoices made by the admin have no visitor
     * and are not reported, because no ad brought them. Goes from the server only: most payments are
     * approved by the admin later, when the client's browser is not there.
     */
    public function paid(Invoice $invoice): void
    {
        $visitor = $invoice->meta_visitor;
        if (! $visitor) {
            return;
        }
        if ((float) $invoice->total > 0) {
            $this->store('Purchase', 'paid-'.$invoice->id, self::content($visitor['content'], (float) $invoice->total) + ['order_id' => $invoice->number], $visitor['user'], route('client.invoices.show', $invoice));
        }
        rescue(fn () => $invoice->forceFill(['meta_visitor' => null])->save());
    }

    /**
     * What the browser has to send from this page.
     *
     * @return list<array{name: string, id: string, data: array<string, mixed>}>
     */
    public function browserEvents(Request $request): array
    {
        if (! $this->tracks($request)) {
            return [];
        }

        return [...$request->attributes->get(self::PAGE_KEY, []), ...($request->hasSession() ? $request->session()->pull(self::SESSION_KEY, []) : [])];
    }

    /** @return array<string, mixed> */
    public static function content(string $name, ?float $value = null): array
    {
        return ['content_name' => $name] + ($value === null ? [] : ['value' => round($value, 2), 'currency' => Setting::get('currency')]);
    }

    /**
     * Keeps the click id of a Facebook ad for 90 days, as the Pixel does in browsers that let it run. The cookie is
     * shared with the billing domain, where the order is placed.
     */
    public function rememberClick(Request $request): void
    {
        $click = $request->query('fbclid');
        if (! is_string($click) || ! preg_match('/^[\w.-]{1,500}$/D', $click) || Str::endsWith((string) $this->cookie($request, '_fbc'), '.'.$click)) {
            return;
        }
        $value = 'fb.1.'.now()->getTimestampMs().'.'.$click;
        $request->cookies->set('_fbc', $value);
        $website = (string) parse_url((string) config('app.website_url'), PHP_URL_HOST);
        $shared = $website !== '' && Str::endsWith('.'.$request->getHost(), '.'.$website);
        Cookie::queue(Cookie::make('_fbc', $value, 60 * 24 * 90, '/', $shared ? $website : null, $request->isSecure(), false, false, 'lax'));
    }

    /**
     * Who the visitor is, in the form Meta matches on. Personal details are hashed.
     *
     * @return array<string, mixed>
     */
    private function visitor(Request $request): array
    {
        $user = $request->user();

        return array_filter([
            'client_ip_address' => $request->ip(),
            'client_user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'fbp' => $this->cookie($request, '_fbp'),
            'fbc' => $this->cookie($request, '_fbc'),
        ] + ($user ? $this->hashed($user) : []));
    }

    /** @return array<string, list<string>> */
    private function hashed(User $user): array
    {
        $name = Str::of($user->name)->lower()->replaceMatches('/[^\p{L}\p{M}\s]+/u', '')->squish();

        return array_map(
            fn (string $value): array => [hash('sha256', $value)],
            array_filter([
                'em' => strtolower(trim($user->email)),
                'ph' => (string) PhoneNumber::normalize($user->phone),
                'fn' => (string) $name->before(' '),
                'ln' => $name->contains(' ') ? (string) $name->afterLast(' ') : '',
                'external_id' => (string) $user->id,
            ], 'filled'),
        );
    }

    private function cookie(Request $request, string $name): ?string
    {
        $value = $request->cookies->get($name);

        return is_string($value) && preg_match(self::COOKIE_RULE, $value) ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $visitor
     */
    private function store(string $name, string $id, array $data, array $visitor, string $url): void
    {
        $agent = $visitor['client_user_agent'] ?? '';
        if (! self::serverEnabled() || $agent === '' || preg_match(self::BOTS, $agent)) {
            return;
        }
        rescue(fn () => MetaEvent::firstOrCreate(['name' => $name, 'event_id' => $id], ['payload' => array_filter([
            'event_name' => $name,
            'event_time' => now()->timestamp,
            'event_id' => $id,
            'action_source' => 'website',
            'event_source_url' => Str::limit($url, 1000, ''),
            'user_data' => $visitor,
            'custom_data' => $data,
        ])]));
    }
}
