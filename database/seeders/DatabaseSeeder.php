<?php

namespace Database\Seeders;

use App\Models\Product;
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
        foreach ($plans as $i => [$name, $type, $desc, $m, $y]) {
            Product::firstOrCreate(['name' => $name], [
                'type' => $type, 'description' => $desc, 'price_monthly' => $m, 'price_yearly' => $y, 'sort' => $i,
            ]);
        }
    }
}
