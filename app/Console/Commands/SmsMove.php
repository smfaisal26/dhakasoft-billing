<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Setting;
use App\Services\Sms\SmsMoney;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Fills the new bulk SMS site with everything about SMS from the billing site: the admins, the clients who use SMS
 * with their passwords, balances, rates and API keys, and the contacts, templates, campaigns, packages and gateways.
 * Ids stay the same. Nothing is deleted there; only open SMS invoices are cancelled, because they are paid here now.
 */
class SmsMove extends Command
{
    private const SOURCE = 'billing_source';

    /** Settings that belong to the billing site or the company website. */
    private const OTHER_SETTINGS = ['client_hidden_menus', 'meta_%', 'offer_%'];

    protected $signature = 'sms:move {from : The folder of the billing site, which must be in maintenance mode}';

    protected $description = 'Move bulk SMS from the billing site to this separate, still empty, SMS site';

    public function handle(): int
    {
        $from = rtrim((string) $this->argument('from'), '/');
        if (! config('app.sms_only')) {
            return $this->stop('This is not the SMS site: SMS_ONLY is not true in its .env.');
        }
        if (! is_file("{$from}/.env")) {
            return $this->stop("There is no .env in {$from}.");
        }
        if (! is_file("{$from}/storage/framework/down")) {
            return $this->stop('Put the billing site in maintenance mode first (php artisan down), so that no balance changes during the move.');
        }
        if (DB::table('users')->exists()) {
            return $this->stop('This site already has users. Only an empty site can be filled.');
        }

        $env = Dotenv::parse((string) file_get_contents("{$from}/.env"));
        $source = $this->source($env);
        if ($source->table('migrations')->orderBy('migration')->pluck('migration')->all() !== DB::table('migrations')->orderBy('migration')->pluck('migration')->all()) {
            return $this->stop('The two sites do not have the same database version. Update both and run their migrations.');
        }
        if ($source->table('sms_messages')->where('status', 'sending')->exists()) {
            return $this->stop('The billing site is still sending SMS. Try again in a few minutes.');
        }

        $oldKey = new Encrypter((string) base64_decode(substr($env['APP_KEY'], 7)), $env['APP_CIPHER'] ?? config('app.cipher'));
        $encryptAgain = fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($oldKey->decryptString($value));
        $users = $this->smsUsers($source);
        $invoices = $this->openInvoices($source, $users);

        DB::transaction(function () use ($source, $users, $invoices, $encryptAgain): void {
            // Resellers may come after their clients, so the link between them is set once everyone is there.
            $this->copy($source, 'users', fn (Builder $q) => $q->whereIn('id', $users), fn (array $row): array => [
                'sms_parent_id' => null, 'hidden_menus' => null, 'remember_token' => null, 'sms_api_key' => $encryptAgain($row['sms_api_key']),
            ]);
            foreach ($source->table('users')->whereIn('id', $users)->whereNotNull('sms_parent_id')->pluck('sms_parent_id', 'id') as $id => $parent) {
                DB::table('users')->where('id', $id)->update(['sms_parent_id' => $parent]);
            }
            $this->copySettings($source);
            $this->copy($source, 'sms_gateways', change: fn (array $row): array => ['config' => $encryptAgain($row['config'])]);
            $this->copy($source, 'products', fn (Builder $q) => $q->where('type', Product::SMS), fn (): array => ['server_id' => null]);
            foreach (['sms_sender_ids', 'sms_groups', 'sms_contacts', 'sms_templates', 'sms_campaigns', 'sms_messages', 'sms_blocks'] as $table) {
                $this->copy($source, $table);
            }
            $this->copy($source, 'sms_transactions', change: fn (): array => ['invoice_item_id' => null]);
            $this->copy($source, 'invoices', fn (Builder $q) => $q->whereIn('id', $invoices), fn (): array => ['meta_visitor' => null]);
            $this->copy($source, 'invoice_items', fn (Builder $q) => $q->whereIn('invoice_id', $invoices));
        });
        Setting::put([]); // forgets the cached settings

        foreach (['users', 'sms_campaigns', 'sms_messages', 'sms_contacts', 'sms_transactions', 'products', 'invoices'] as $table) {
            $this->line(str_pad($table, 18).DB::table($table)->count());
        }
        $before = (int) $source->table('users')->sum('sms_balance');
        $after = (int) DB::table('users')->sum('sms_balance');
        $this->line('SMS balance there '.SmsMoney::toTaka($before).', here '.SmsMoney::toTaka($after));
        if ($before !== $after) {
            return $this->stop('The balances are not equal. Do not open this site.');
        }

        $source->table('invoices')->whereIn('id', $invoices)->update(['status' => 'cancelled', 'updated_at' => now()]);
        $left = $source->table('invoices')->where('status', 'unpaid')->whereExists(fn (Builder $q) => $q->from('invoice_items')->whereColumn('invoice_id', 'invoices.id')->where('sms_topup', true))->pluck('number');
        if ($left->isNotEmpty()) {
            $this->warn('Open invoices with SMS that stay on the billing site (a payment is waiting, or they have other lines): '.$left->join(', '));
        }
        $this->info('Done. Now set SMS_URL in the .env of the billing site.');

        return self::SUCCESS;
    }

    private function stop(string $reason): int
    {
        $this->error($reason);

        return self::FAILURE;
    }

    /** @param  array<string, string|null>  $env */
    private function source(array $env): Connection
    {
        $driver = $env['DB_CONNECTION'] ?? 'sqlite';
        $settings = array_filter([
            'host' => $env['DB_HOST'] ?? null, 'port' => $env['DB_PORT'] ?? null, 'database' => $env['DB_DATABASE'] ?? null,
            'username' => $env['DB_USERNAME'] ?? null, 'password' => $env['DB_PASSWORD'] ?? null, 'unix_socket' => $env['DB_SOCKET'] ?? null,
        ], fn (?string $value): bool => $value !== null);
        config(['database.connections.'.self::SOURCE => array_merge(config("database.connections.{$driver}"), ['url' => null], $settings)]);
        DB::purge(self::SOURCE);

        return DB::connection(self::SOURCE);
    }

    /** @return list<int> the admins, and every client who has used SMS or has its menu */
    private function smsUsers(Connection $source): array
    {
        $openToAll = $source->table('settings')->where('key', 'sms_enabled')->value('value') === '1';
        $ids = $source->table('users')->where(fn (Builder $q) => $q->where('role', 'admin')->orWhere('sms_balance', '>', 0)->orWhere('sms_role', '!=', 'client')
            ->orWhereNotNull('sms_parent_id')->orWhereNotNull('sms_api_key_hash')->orWhereNotNull('sms_rate')->orWhereNotNull('sms_masking_rate')->orWhere('sms_menu', true)
            ->when($openToAll, fn (Builder $q) => $q->orWhereNull('sms_menu')))->pluck('id');
        foreach (['sms_sender_ids', 'sms_groups', 'sms_templates', 'sms_campaigns', 'sms_transactions', 'sms_blocks'] as $table) {
            $ids = $ids->merge($source->table($table)->whereNotNull('user_id')->distinct()->pluck('user_id'));
        }

        return $ids->merge($source->table('users')->whereNotNull('sms_parent_id')->pluck('sms_parent_id'))
            ->merge($source->table('sms_campaigns')->whereNotNull('reseller_id')->distinct()->pluck('reseller_id'))
            ->merge($this->openInvoiceQuery($source)->pluck('user_id'))
            ->unique()->values()->all();
    }

    /**
     * @param  list<int>  $users
     * @return list<int>
     */
    private function openInvoices(Connection $source, array $users): array
    {
        return $this->openInvoiceQuery($source)->whereIn('user_id', $users)->pluck('id')->all();
    }

    /** Unpaid invoices for nothing but SMS, without a payment that is waiting or has come in. */
    private function openInvoiceQuery(Connection $source): Builder
    {
        $items = fn (Builder $q): Builder => $q->from('invoice_items')->whereColumn('invoice_id', 'invoices.id');

        return $source->table('invoices')->where('status', 'unpaid')
            ->whereExists(fn (Builder $q) => $items($q)->where('sms_topup', true))
            ->whereNotExists(fn (Builder $q) => $items($q)->where(fn (Builder $q) => $q->where('sms_topup', false)->orWhereNotNull('service_id')->orWhereNotNull('domain_id')))
            ->whereNotExists(fn (Builder $q) => $q->from('payments')->whereColumn('invoice_id', 'invoices.id')->whereIn('status', ['pending', 'completed']));
    }

    private function copySettings(Connection $source): void
    {
        $query = $source->table('settings');
        foreach (self::OTHER_SETTINGS as $pattern) {
            $query->where('key', 'not like', $pattern);
        }
        // Invoice numbers of the two sites must not look the same, and SMS is what every client comes here for.
        $settings = ['invoice_prefix' => 'SMS-', 'sms_enabled' => '1'] + $query->pluck('value', 'key')->all();
        DB::table('settings')->delete();
        DB::table('settings')->insert(array_map(fn (string $key, ?string $value): array => ['key' => $key, 'value' => $value], array_keys($settings), $settings));
    }

    /**
     * @param  (callable(Builder): mixed)|null  $only
     * @param  (callable(array<string, mixed>): array<string, mixed>)|null  $change  the columns that get another value
     */
    private function copy(Connection $source, string $table, ?callable $only = null, ?callable $change = null): void
    {
        $query = $source->table($table);
        if ($only) {
            $only($query);
        }
        $query->chunkById(200, function ($rows) use ($table, $change): void {
            DB::table($table)->insert($rows->map(fn (object $row): array => $change ? array_merge((array) $row, $change((array) $row)) : (array) $row)->all());
        });
    }
}
