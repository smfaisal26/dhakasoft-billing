<?php

namespace App\Services;

use App\Models\Setting;

/**
 * The client panel menus an admin can give or hide, for everyone or for one client.
 */
class ClientMenu
{
    public const SMS = 'sms';

    /**
     * "pages" are the routes closed along with the menu. A single invoice and its payment stay open without the
     * invoice menu, because orders, top-ups and emails send the client there to pay.
     *
     * @var array<string, array{label: string, icon: string, route: string, pages: list<string>}>
     */
    public const ITEMS = [
        'services' => ['label' => 'আমার সার্ভিস', 'icon' => '🖥️', 'route' => 'client.services', 'pages' => ['client.services', 'client.services.*']],
        'domains' => ['label' => 'আমার ডোমেইন', 'icon' => '🌐', 'route' => 'client.domains', 'pages' => ['client.domains', 'client.domains.show', 'client.domains.nameservers', 'client.domains.epp', 'client.domains.autorenew']],
        'invoices' => ['label' => 'ইনভয়েস', 'icon' => '🧾', 'route' => 'client.invoices', 'pages' => ['client.invoices']],
        'tickets' => ['label' => 'সাপোর্ট', 'icon' => '💬', 'route' => 'client.tickets', 'pages' => ['client.tickets', 'client.tickets.*']],
        'order' => ['label' => 'নতুন অর্ডার', 'icon' => '🛒', 'route' => 'home', 'pages' => ['home', 'packages', 'client.order', 'client.order.store', 'offer.order', 'client.offer.store']],
        'domain_search' => ['label' => 'ডোমেইন খুঁজুন', 'icon' => '🔎', 'route' => 'domains.search', 'pages' => ['domains.search', 'client.domains.order']],
        self::SMS => ['label' => 'BULK SMS', 'icon' => '📨', 'route' => 'client.sms.index', 'pages' => []], // guarded by SmsAccess
    ];

    /** Menus that do not exist on the separate bulk SMS site. */
    private const NOT_ON_SMS_SITE = ['services', 'domains', 'domain_search'];

    /** @return array<string, array{label: string, icon: string, route: string, pages: list<string>}> */
    public static function items(): array
    {
        return config('app.sms_only') ? array_diff_key(self::ITEMS, array_flip(self::NOT_ON_SMS_SITE)) : self::ITEMS;
    }

    /** @return list<string> */
    public static function hiddenByDefault(): array
    {
        return json_decode((string) Setting::get('client_hidden_menus'), true) ?: [];
    }

    public static function shownByDefault(string $key): bool
    {
        return $key === self::SMS ? Setting::get('sms_enabled') === '1' : ! in_array($key, self::hiddenByDefault(), true);
    }

    /**
     * The menus left out of a submitted selection. BULK SMS is kept in its own setting and column.
     *
     * @param  list<string>  $selected
     * @return list<string>
     */
    public static function hiddenFrom(array $selected): array
    {
        return array_values(array_diff(array_keys(self::items()), $selected, [self::SMS]));
    }
}
