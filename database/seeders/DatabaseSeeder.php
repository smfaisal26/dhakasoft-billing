<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\TldPrice;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@example.com')], [
            'name' => 'Admin',
            'password' => env('ADMIN_PASSWORD', 'admin12345'),
            'role' => 'admin',
        ]);

        $plans = [
            ['Starter Hosting', 'hosting', "1 GB NVMe SSD\n1 Website\nFree SSL\ncPanel", 99, 999],
            ['Business Hosting', 'hosting', "10 GB NVMe SSD\n5 Websites\nFree SSL\nDaily Backup", 299, 2999],
            ['Pro Hosting', 'hosting', "Unlimited SSD\nUnlimited Websites\nFree SSL\nPriority Support", 599, 5999],
            ['.com Domain', 'domain', "Domain registration\nDNS management", null, 1550],
        ];
        foreach ([['com', 1550, 1650], ['net', 1750, 1850], ['org', 1650, 1750], ['xyz', 350, 1650], ['com.bd', 1200, 1200, false]] as $i => $t) {
            TldPrice::firstOrCreate(['tld' => $t[0]], ['register_price' => $t[1], 'renew_price' => $t[2], 'auto_register' => $t[3] ?? true, 'sort' => $i]);
        }

        foreach ($plans as $i => [$name, $type, $desc, $m, $y]) {
            Product::firstOrCreate(['name' => $name], [
                'type' => $type, 'description' => $desc, 'price_monthly' => $m, 'price_yearly' => $y, 'sort' => $i,
            ]);
        }
    }
}
